<?php

namespace Tests\Feature;

use App\Enums\MarkupType;
use App\Exceptions\ProviderException;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\ProviderCategory;
use App\Services\TopUp\CatalogSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesCatalog;
use Tests\TestCase;

/** The G2Bulk catalogue sync: games, packages, live costs and availability. */
class CatalogSyncTest extends TestCase
{
    use MakesCatalog, RefreshDatabase;

    private const K60 = '60 UC';

    private const K325 = '325 UC';

    private $game;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'g2bulk.api_key' => 'test-key-123',
            'g2bulk.base_url' => 'https://api.g2bulk.com',
            'topup.sync_delay_ms' => 0,
        ]);

        $this->game = $this->makeGame(['slug' => 'pubg-mobile', 'provider_category_id' => 'pubgm']);
    }

    /** @return list<array{name:string,amount:mixed}> */
    private static function defaultCatalogue(): array
    {
        return [
            ['name' => self::K60, 'amount' => '0.9000'],
            ['name' => self::K325, 'amount' => 4.5],
        ];
    }

    /** @return array<string, \GuzzleHttp\Promise\PromiseInterface> */
    private function responses(?array $catalogue = null): array
    {
        return [
            '*/v1/games/pubgm/catalogue' => Http::response(['success' => true, 'game' => ['code' => 'pubgm', 'name' => 'PUBG Mobile'], 'catalogues' => $catalogue ?? self::defaultCatalogue()]),
            '*/v1/games/fields' => Http::response(['success' => true, 'info' => ['fields' => ['userid']]]),
            '*/v1/games' => Http::response(['success' => true, 'games' => [
                ['code' => 'pubgm', 'name' => 'PUBG Mobile'],
                ['code' => 'other_game', 'name' => 'Other Game'],
            ]]),
        ];
    }

    private function fakeCatalog(?array $catalogue = null): void
    {
        // Start from a clean fake so a second call really replaces the first one, and keep real requests blocked.
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();

        Http::fake($this->responses($catalogue));
    }

    private function sync(): array
    {
        return app(CatalogSyncService::class)->sync();
    }

    private function linkedProduct(string $offerId, string $cost, MarkupType $type, string $value, array $attributes = []): Product
    {
        return $this->makeProduct($this->game, $cost, $type, $value, ['provider_offer_id' => $offerId] + $attributes);
    }

    public function test_sync_mirrors_categories_offers_and_fields(): void
    {
        $this->fakeCatalog();

        $summary = $this->sync();

        $this->assertSame(2, $summary['categories']);
        $this->assertSame(1, $summary['linked_categories']);
        $this->assertSame(2, $summary['offers']);
        $this->assertSame([], $summary['errors']);

        $this->assertDatabaseHas('provider_categories', ['provider' => 'g2bulk', 'provider_category_id' => 'pubgm', 'name' => 'PUBG Mobile']);
        $this->assertDatabaseHas('provider_categories', ['provider' => 'g2bulk', 'provider_category_id' => 'other_game']);
        $this->assertDatabaseHas('provider_offers', [
            'provider' => 'g2bulk', 'provider_category_id' => 'pubgm', 'provider_offer_id' => self::K60, 'provider_cost' => '0.9000', 'is_available' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog.synced']);

        $category = ProviderCategory::where('provider_category_id', 'pubgm')->firstOrFail();
        $this->assertSame('player_id', $category->fields[0]['key']);
    }

    public function test_a_linked_game_without_player_fields_gets_user_id_and_server_id_boxes(): void
    {
        Http::fake(['*/v1/games/fields' => Http::response(['success' => true, 'info' => ['fields' => ['userid', 'zoneid']]])] + $this->responses());

        $this->sync();

        $fields = $this->game->fields()->get();
        $this->assertSame(['player_id', 'server_id'], $fields->pluck('provider_field_name')->all());
        $this->assertSame(['User ID', 'Server ID'], $fields->pluck('label')->all());
        $this->assertTrue($fields->every(fn ($f) => $f->required));
    }

    public function test_a_game_that_already_has_fields_keeps_them(): void
    {
        $this->makeField($this->game)->forceFill(['label' => 'Game ID'])->save();
        $this->fakeCatalog();

        $this->sync();
        $this->sync();

        $fields = $this->game->fields()->get();
        $this->assertCount(1, $fields);
        $this->assertSame('Game ID', $fields[0]->label);
    }

    public function test_a_game_with_no_fields_at_g2bulk_still_asks_for_the_user_id(): void
    {
        Http::fake(['*/v1/games/fields' => Http::response(['success' => true, 'info' => ['fields' => []]])] + $this->responses());

        $this->sync();

        $this->assertSame(['player_id'], $this->game->fields()->pluck('provider_field_name')->all());
    }

    public function test_only_linked_categories_are_fetched_in_detail(): void
    {
        $this->fakeCatalog();

        $this->sync();

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/v1/games/other_game/'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/v1/games/pubgm/catalogue'));
    }

    public function test_markup_products_follow_the_new_cost_and_history_is_written(): void
    {
        $fixed = $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');      // 1.00
        $percent = $this->linkedProduct(self::K325, '4.00', MarkupType::PercentMarkup, '25');   // 5.00
        $this->fakeCatalog();

        $summary = $this->sync();

        $this->assertSame(2, $summary['price_changes']);

        $fixed = $fixed->fresh();
        $this->assertSame('0.9000', $fixed->provider_cost);
        $this->assertSame('1.1000', $fixed->selling_price);

        $percent = $percent->fresh();
        $this->assertSame('4.5000', $percent->provider_cost);
        $this->assertSame('5.6300', $percent->selling_price);

        $this->assertDatabaseHas('product_price_histories', [
            'product_id' => $fixed->id,
            'old_cost' => '0.8000',
            'new_cost' => '0.9000',
            'old_price' => '1.0000',
            'new_price' => '1.1000',
            'changed_by' => null,
            'reason' => 'Provider cost sync',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'price.cost_synced', 'subject_id' => $fixed->id]);
    }

    public function test_a_fixed_price_stays_but_is_flagged_when_the_cost_rises_above_it(): void
    {
        $product = $this->linkedProduct(self::K325, '0.80', MarkupType::FixedPrice, '1.00');
        $this->fakeCatalog();

        $this->sync();

        $product = $product->fresh();
        $this->assertSame('1.0000', $product->selling_price);
        $this->assertSame('4.5000', $product->provider_cost);
        $this->assertTrue($product->isBelowCost());
    }

    public function test_a_second_identical_sync_changes_nothing(): void
    {
        $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');
        $this->fakeCatalog();

        $first = $this->sync();
        $histories = ProductPriceHistory::count();
        $second = $this->sync();

        $this->assertSame(1, $first['price_changes']);
        $this->assertSame(0, $second['price_changes']);
        $this->assertSame($histories, ProductPriceHistory::count());
    }

    public function test_a_product_whose_offer_disappeared_becomes_unavailable_and_returns_later(): void
    {
        $gone = $this->linkedProduct('Gone', '0.80', MarkupType::FixedMarkup, '0.20');
        $hidden = $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20', ['is_available' => false]);
        $this->fakeCatalog();

        $summary = $this->sync();

        $this->assertSame(1, $summary['products_unavailable']);
        $this->assertFalse($gone->fresh()->is_available);
        $this->assertTrue($hidden->fresh()->is_available);
    }

    public function test_a_package_without_a_price_becomes_unavailable(): void
    {
        $product = $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');
        $this->fakeCatalog([
            ['name' => self::K60, 'amount' => 0],
            ['name' => self::K325, 'amount' => '4.50'],
        ]);

        $summary = $this->sync();

        $this->assertSame(1, $summary['skipped_offers']);
        $this->assertFalse($product->fresh()->is_available);
    }

    public function test_offers_missing_from_the_response_are_marked_unavailable_in_the_mirror(): void
    {
        $this->fakeCatalog();
        $this->sync();

        $this->fakeCatalog([['name' => self::K60, 'amount' => '0.9000']]);
        $this->sync();

        $this->assertDatabaseHas('provider_offers', ['provider_offer_id' => self::K60, 'is_available' => 1]);
        $this->assertDatabaseHas('provider_offers', ['provider_offer_id' => self::K325, 'is_available' => 0]);
    }

    public function test_package_names_that_are_plain_numbers_sync_next_to_text_names(): void
    {
        // Mobile Legends at G2Bulk: "86", "172", "Weekly Elite Pack"... PHP turns "86" into an integer array key.
        $number = $this->linkedProduct('86', '1.00', MarkupType::FixedMarkup, '0.20');
        $gone = $this->linkedProduct('Old Pass', '1.00', MarkupType::FixedMarkup, '0.20');
        $this->fakeCatalog([
            ['name' => '86', 'amount' => '1.20'],
            ['name' => '172', 'amount' => '2.40'],
            ['name' => 'Weekly Elite Pack', 'amount' => '1.50'],
        ]);
        $this->sync();

        $this->fakeCatalog([
            ['name' => '86', 'amount' => '1.20'],
            ['name' => 'Weekly Elite Pack', 'amount' => '1.50'],
        ]);
        $summary = $this->sync();

        $this->assertSame([], $summary['errors']);
        $this->assertSame('1.2000', $number->fresh()->provider_cost);
        $this->assertTrue($number->fresh()->is_available);
        $this->assertFalse($gone->fresh()->is_available);
        $this->assertDatabaseHas('provider_offers', ['provider_offer_id' => '86', 'is_available' => 1]);
        $this->assertDatabaseHas('provider_offers', ['provider_offer_id' => '172', 'is_available' => 0]);
        $this->assertDatabaseHas('provider_offers', ['provider_offer_id' => 'Weekly Elite Pack', 'is_available' => 1]);
    }

    public function test_an_empty_offer_list_changes_nothing(): void
    {
        $product = $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');
        $this->fakeCatalog([]);

        $summary = $this->sync();

        $this->assertCount(1, $summary['errors']);
        $product = $product->fresh();
        $this->assertSame('0.8000', $product->provider_cost);
        $this->assertTrue($product->is_available);
    }

    public function test_one_failing_category_does_not_stop_the_others(): void
    {
        $this->makeGame(['slug' => 'broken-game', 'provider_category_id' => 'bad_game']);
        $product = $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');

        Http::fake(['*/v1/games/bad_game/catalogue' => Http::response(['success' => false, 'message' => 'Game not found'], 404)] + $this->responses());

        $summary = $this->sync();

        $this->assertCount(1, $summary['errors']);
        $this->assertStringContainsString('bad_game', $summary['errors'][0]);
        $this->assertSame('0.9000', $product->fresh()->provider_cost);
    }

    public function test_an_authentication_error_stops_the_whole_sync(): void
    {
        $product = $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');
        Http::fake([
            '*/v1/games' => $this->responses()['*/v1/games'],
            '*' => Http::response(['success' => false, 'message' => 'Invalid API key'], 401),
        ]);

        try {
            $this->sync();
            $this->fail('A 401 must abort the sync.');
        } catch (ProviderException $e) {
            $this->assertTrue($e->isAuthError());
            $this->assertSame('0.8000', $product->fresh()->provider_cost);
        }
    }

    public function test_the_sync_command_runs(): void
    {
        $this->linkedProduct(self::K60, '0.80', MarkupType::FixedMarkup, '0.20');
        $this->fakeCatalog();

        $this->artisan('g2bulk:sync')->assertExitCode(0);

        $this->assertSame('0.9000', Product::where('provider_offer_id', self::K60)->firstOrFail()->provider_cost);
    }

    public function test_the_status_command_needs_a_key(): void
    {
        config(['g2bulk.api_key' => '']);

        $this->artisan('g2bulk:status')->assertExitCode(1);
    }

    public function test_the_status_command_shows_the_balance(): void
    {
        Http::fake(['*/v1/getMe' => Http::response(['success' => true, 'user_id' => 42, 'username' => 'keoshop', 'balance' => '100.0000'])]);

        $this->artisan('g2bulk:status')
            ->expectsOutputToContain('Account: keoshop')
            ->expectsOutputToContain('Balance: 100')
            ->assertExitCode(0);

        Http::assertSent(fn (Request $r) => $r->hasHeader('X-API-Key', 'test-key-123'));
    }

    public function test_the_status_command_reports_a_rejected_key(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'message' => 'Invalid API key'], 401)]);

        $this->artisan('g2bulk:status')->assertExitCode(1);
    }
}

<?php

namespace Tests\Feature;

use App\Services\TopUp\G2BulkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServerFieldMappingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'g2bulk.api_key' => 'test-key-123',
            'g2bulk.base_url' => 'https://api.g2bulk.com',
            'topup.fake_provider' => false,
        ]);
    }

    private function order(array $fields): void
    {
        Http::fake(['*/v1/games/mlbb/order' => Http::response(['success' => true, 'order' => ['order_id' => 7001, 'status' => 'pending']])]);

        app(G2BulkService::class)->createOrder('mlbb', 'Weekly Pass', $fields, (string) Str::uuid());
    }

    public function test_the_old_zone_id_field_is_sent_as_server_id(): void
    {
        $this->order(['player_id' => '411865236', 'zone_id' => '3864']);

        Http::assertSent(fn (Request $r) => $r['player_id'] === '411865236' && $r['server_id'] === '3864' && ! isset($r['zone_id']));
    }

    public function test_a_server_id_field_is_still_sent_as_it_is(): void
    {
        $this->order(['player_id' => '411865236', 'server_id' => '3864']);

        Http::assertSent(fn (Request $r) => $r['server_id'] === '3864');
    }

    public function test_server_id_wins_over_zone_id(): void
    {
        $this->order(['player_id' => '1', 'server_id' => '111', 'zone_id' => '222']);

        Http::assertSent(fn (Request $r) => $r['server_id'] === '111');
    }

    public function test_games_without_a_server_send_none(): void
    {
        $this->order(['player_id' => '411865236']);

        Http::assertSent(fn (Request $r) => $r['player_id'] === '411865236' && ! isset($r['server_id']));
    }
}

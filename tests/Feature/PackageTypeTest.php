<?php

namespace Tests\Feature;

use App\Enums\PackageType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCatalog;
use Tests\TestCase;

class PackageTypeTest extends TestCase
{
    use MakesCatalog, RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Admin])->save();

        return $user;
    }

    public function test_both_customer_pages_show_special_packages_first_in_their_own_group(): void
    {
        $game = $this->makeGame();
        $this->makeProduct($game, attributes: ['name' => '86 Gems', 'sort_order' => 1]);
        $this->makeProduct($game, attributes: ['name' => 'Weekly Elite Pack', 'sort_order' => 2, 'package_type' => 'special']);

        foreach (['games.show', 'games.topup'] as $route) {
            $this->get(route($route, $game->slug))
                ->assertOk()
                ->assertSeeInOrder(['Special package', 'Weekly Elite Pack', 'Other package', '86 Gems']);
        }
    }

    public function test_a_game_with_one_kind_of_package_has_no_group_headings(): void
    {
        $game = $this->makeGame();
        $this->makeProduct($game, attributes: ['name' => '86 Gems']);

        foreach (['games.show', 'games.topup'] as $route) {
            $this->get(route($route, $game->slug))
                ->assertOk()
                ->assertSee('86 Gems')
                ->assertDontSee('Other package')
                ->assertDontSee('Special package');
        }
    }

    public function test_an_admin_can_change_the_package_type(): void
    {
        $product = $this->makeProduct();
        $data = ['name' => $product->name, 'status' => 'active', 'is_available' => '1'];
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.products.update', $product), $data + ['package_type' => 'special'])
            ->assertSessionHasNoErrors();
        $this->assertSame(PackageType::Special, $product->fresh()->package_type);

        $this->actingAs($admin)->patch(route('admin.products.update', $product), $data + ['package_type' => 'nonsense'])
            ->assertSessionHasErrors('package_type');
        $this->assertSame(PackageType::Special, $product->fresh()->package_type);
    }

    public function test_the_first_guess_separates_plain_amounts_from_named_packs(): void
    {
        foreach (['86', '60 UC', '100 Diamonds', '20 000 Coins', '1.5K Stars', '60 WOW Coins'] as $name) {
            $this->assertSame(PackageType::Other, PackageType::guess($name), $name);
        }

        foreach (['Weekly Elite Pack', 'Twilight', '50 + 5 WEB BONUS', '1800 UC (discounted)', '049deal'] as $name) {
            $this->assertSame(PackageType::Special, PackageType::guess($name), $name);
        }
    }
}

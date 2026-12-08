<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PromoBannerTest extends TestCase
{
    use RefreshDatabase;

    private const FILE = 'branding/pppppppppppppppppppppppppppppppppppppppp.png';

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::SuperAdmin->value])->save();

        return $user;
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        $colors = [];
        foreach (SiteSettings::DEFAULT_COLORS as $key => $value) {
            $colors['color_'.$key] = $value;
        }

        return array_merge(['site_name' => 'Neon Games'], $colors, $override);
    }

    public function test_the_bundled_promotion_shows_until_a_picture_is_saved(): void
    {
        $this->get('/')->assertOk()->assertSee('art/we-promo-kh-v6.png', false);

        app(SiteSettings::class)->set(['promo_path' => self::FILE]);

        $this->get('/')->assertOk()->assertDontSee('art/we-promo-kh-v6.png', false);
    }

    public function test_saved_promotion_banner_shows_with_its_link(): void
    {
        app(SiteSettings::class)->set(['promo_path' => self::FILE, 'promo_link' => '/games']);

        $this->get('/')->assertOk()
            ->assertSee('href="/games" class="kt-promo block"', false)
            ->assertSee(self::FILE, false);
    }

    public function test_an_unsafe_saved_link_is_ignored(): void
    {
        app(SiteSettings::class)->set(['promo_path' => self::FILE, 'promo_link' => 'javascript:alert(1)']);

        $this->get('/')->assertOk()
            ->assertSee('<div class="kt-promo">', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_admin_can_set_the_link_and_remove_the_picture(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put(self::FILE, 'x');
        app(SiteSettings::class)->set(['promo_path' => self::FILE]);

        $this->actingAs($this->superAdmin())->get(route('admin.settings.edit'))
            ->assertOk()->assertSee('Home page promotion banner')->assertSee('name="remove_promo"', false);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.settings.update'), $this->payload(['promo_link' => '/wallet/deposit']))
            ->assertRedirect(route('admin.settings.edit'));
        $this->assertSame('/wallet/deposit', app(SiteSettings::class)->promo()['link']);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.settings.update'), $this->payload(['remove_promo' => '1']))
            ->assertRedirect(route('admin.settings.edit'));
        $this->assertNull(app(SiteSettings::class)->promo());
        Storage::disk('public')->assertMissing(self::FILE);
    }

    public function test_a_bad_link_is_refused(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.settings.update'), $this->payload(['promo_link' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('promo_link');
    }
}

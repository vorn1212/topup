<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_users_see_a_log_out_button_in_the_header(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Log Out');
    }

    public function test_guests_do_not_see_the_log_out_button(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('action="'.route('logout').'"', false)
            ->assertSee('Log in');
    }

    public function test_the_header_button_logs_the_user_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect();

        $this->assertGuest();
    }
}

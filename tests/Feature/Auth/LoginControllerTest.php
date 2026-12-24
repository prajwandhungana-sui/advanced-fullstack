<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Log in');
    }

    public function test_user_can_log_in_with_any_letter_case_in_the_email(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com']);

        $response = $this->post(route('login.store'), ['email' => 'Asha@Example.com', 'password' => 'password']);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_returns_the_user_to_the_page_they_asked_for(): void
    {
        $seller = User::factory()->seller()->create();
        $this->get(route('seller.dashboard'))->assertRedirect(route('login'));

        $response = $this->post(route('login.store'), ['email' => $seller->email, 'password' => 'password']);

        $response->assertRedirect(route('seller.dashboard'));
    }

    public function test_rejects_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);

        $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_blocks_the_sixth_attempt_within_a_minute(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Too many login attempts. Please try again in 60 seconds.']);
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }
}

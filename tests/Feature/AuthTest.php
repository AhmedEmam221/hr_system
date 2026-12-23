<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_screen_is_accessible_to_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
    }

    public function test_authenticated_user_is_redirected_from_login(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('hr_member');

        $response = $this->actingAs($user)->get(route('login'));

        $response->assertRedirect(route('home'));
    }

    public function test_valid_credentials_authenticate_and_regenerate_session(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('Password12'),
            'is_active' => true,
        ]);
        $user->assignRole('bod');

        $response = $this->post(route('login.attempt'), [
            'email' => 'user@example.com',
            'password' => 'Password12',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('bod'));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('Password12'),
            'is_active' => true,
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'user@example.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('Password12'),
            'is_active' => false,
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'user@example.com',
            'password' => 'Password12',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_clears_session(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
    }

    public function test_register_is_blocked_when_accounts_exist(): void
    {
        User::factory()->create();

        $response = $this->get(route('register'));

        $response->assertRedirect(route('login'));
    }

    public function test_bootstrap_registration_creates_bod_account(): void
    {
        $this->assertDatabaseCount('users', 0);

        $response = $this->post(route('register.attempt'), [
            'name' => 'Bootstrap Administrator',
            'email' => 'bod@example.com',
            'password' => 'Password12',
            'password_confirmation' => 'Password12',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseCount('users', 1);
        $user = User::where('email', 'bod@example.com')->first();
        $this->assertTrue($user->hasRole('bod'));
        $this->assertTrue($user->isActive());
    }

    public function test_registration_requires_valid_data(): void
    {
        $response = $this->post(route('register.attempt'), []);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_forgot_password_sends_reset_link(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->post(route('password.email'), ['email' => 'user@example.com']);

        $response->assertSessionHas('status');
        $this->assertStringContainsString('reset link', $response->getSession()->get('status'));
    }
}

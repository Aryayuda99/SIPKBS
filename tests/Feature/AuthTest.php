<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_username_and_is_redirected_to_admin(): void
    {
        $user = User::factory()->create([
            'username' => 'admin-sipkbs',
            'email' => 'admin@example.test',
            'password' => 'secret-password',
        ]);

        $response = $this->post('/login', [
            'login' => 'admin-sipkbs',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_login_with_email(): void
    {
        $user = User::factory()->create([
            'username' => 'admin-sipkbs',
            'email' => 'admin@example.test',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'login' => 'admin@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_validates_required_fields_and_rejects_invalid_credentials(): void
    {
        $this->from('/')->post('/login', [])->assertSessionHasErrors(['login', 'password']);

        $this->from('/')->post('/login', [
            'login' => 'unknown-admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_admin_route_requires_authentication_and_logout_ends_session(): void
    {
        $this->seed(CoaSeeder::class);
        $this->get('/admin')->assertRedirect(route('login'));

        $user = User::factory()->create(['username' => 'admin-sipkbs']);
        $this->actingAs($user);

        $this->get('/admin')->assertOk();
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_admin_can_request_and_complete_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'username' => 'admin-reset',
            'email' => 'reset@balisunaran.test',
            'password' => 'old-password',
        ]);

        $this->get(route('password.request'))->assertOk()->assertSee('Lupa kata sandi');

        $this->post(route('password.email'), [
            'email' => 'reset@balisunaran.test',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'reset@balisunaran.test',
        ]);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Buat kata sandi baru');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }
}

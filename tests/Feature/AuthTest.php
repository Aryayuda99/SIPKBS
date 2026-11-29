<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_username_and_session_is_regenerated(): void
    {
        $user = User::factory()->create([
            'username' => 'admin-sipkbs',
            'email' => 'admin@example.test',
            'password' => 'secret-password',
        ]);
        $sessionId = session()->getId();

        $response = $this->post('/login', [
            'login' => 'admin-sipkbs',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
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
        $this->from('/login')->post('/login', [])->assertSessionHasErrors(['login', 'password']);

        $this->from('/login')->post('/login', [
            'login' => 'unknown-admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_admin_route_requires_authentication(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_authenticated_admin_can_access_admin_route_and_logout(): void
    {
        $user = User::factory()->create(['username' => 'admin-sipkbs']);
        $this->actingAs($user);

        $this->get('/admin')->assertNoContent();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }
}

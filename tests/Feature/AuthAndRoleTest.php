<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_login_from_pos(): void
    {
        $this->get('/pos')->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_username_or_email_and_logout(): void
    {
        $cashier = User::factory()->create([
            'username' => 'kasir01',
            'email' => 'kasir01@zerotsu.test',
            'password' => Hash::make('secret123'),
            'role' => UserRole::CASHIER,
            'is_active' => true,
        ]);

        // Login with username
        $this->post('/login', [
            'login' => 'kasir01',
            'password' => 'secret123',
        ])->assertRedirect(route('pos'));

        $this->assertAuthenticatedAs($cashier);

        // Logout
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Login with email
        $this->post('/login', [
            'login' => 'kasir01@zerotsu.test',
            'password' => 'secret123',
        ])->assertRedirect(route('pos'));

        $this->assertAuthenticatedAs($cashier);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'inactive01',
            'email' => 'inactive@zerotsu.test',
            'password' => Hash::make('secret123'),
            'role' => UserRole::CASHIER,
            'is_active' => false,
        ]);

        $this->post('/login', [
            'login' => 'inactive01',
            'password' => 'secret123',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_role_middleware_blocks_cashier_and_allows_admin(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])->get('/_test-admin-only', fn () => 'ok');

        $cashier = User::factory()->create([
            'role' => UserRole::CASHIER,
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)->get('/_test-admin-only')->assertForbidden();
        $this->actingAs($admin)->get('/_test-admin-only')->assertOk()->assertSee('ok');
    }
}

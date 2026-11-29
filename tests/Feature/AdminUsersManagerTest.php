<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\UsersManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_route_is_protected_by_auth_and_admin_role(): void
    {
        $cashier = User::factory()->create(['role' => UserRole::CASHIER]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->actingAs($cashier)->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }

    public function test_admin_can_create_edit_and_toggle_cashier_accounts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->actingAs($admin);

        $component = Livewire::test(UsersManager::class)
            ->call('openCreateModal')
            ->set('name', 'Rina Barista')
            ->set('username', 'rina_pos')
            ->set('email', 'rina@zerotsu.test')
            ->set('role', 'cashier')
            ->set('password', 'secret123')
            ->set('pin_code', '1234')
            ->call('saveUser')
            ->assertHasNoErrors()
            ->assertSet('showUserModal', false);

        $cashier = User::where('username', 'rina_pos')->first();
        $this->assertNotNull($cashier);
        $this->assertEquals(UserRole::CASHIER, $cashier->role);
        $this->assertTrue($cashier->is_active);
        $this->assertNotNull($cashier->pin_code);

        // Edit & deactivate cashier
        $component
            ->call('openEditModal', $cashier->id)
            ->set('name', 'Rina Senior Barista')
            ->call('saveUser')
            ->assertHasNoErrors()
            ->call('toggleActive', $cashier->id);

        $this->assertSame('Rina Senior Barista', $cashier->fresh()->name);
        $this->assertFalse($cashier->fresh()->is_active);

        // Self-deactivation guard
        $component->call('toggleActive', $admin->id);
        $this->assertTrue($admin->fresh()->is_active);
    }
}

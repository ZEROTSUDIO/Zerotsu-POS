<?php

namespace Tests\Feature;

use App\Enums\InventoryMovementType;
use App\Enums\UserRole;
use App\Livewire\Admin\MenuManager;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMenuManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menu_route_requires_admin_role(): void
    {
        $cashier = User::factory()->create(['role' => UserRole::CASHIER]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->get('/admin/menu')->assertRedirect(route('login'));
        $this->actingAs($cashier)->get('/admin/menu')->assertForbidden();
        $this->actingAs($admin)->get('/admin/menu')->assertOk();
    }

    public function test_admin_can_crud_categories_and_products_with_opening_stock_ledger_and_cache_sync(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->actingAs($admin);

        cache()->put('pos_active_categories', 'stale', 300);
        cache()->put('pos_active_products_count', 99, 300);

        $component = Livewire::test(MenuManager::class)
            ->call('openCreateCategoryModal')
            ->set('categoryName', 'Signature Coffee')
            ->set('categoryDescription', 'House espresso specials')
            ->call('saveCategory')
            ->assertHasNoErrors()
            ->assertSet('showCategoryModal', false);

        $category = Category::where('slug', 'signature-coffee')->first();
        $this->assertNotNull($category);
        $this->assertFalse(cache()->has('pos_active_categories'));

        // Create product with opening stock 12
        $component
            ->call('openCreateProductModal')
            ->set('category_id', $category->id)
            ->set('sku', 'sig-latte')
            ->set('name', 'Zerotsu Signature Latte')
            ->set('cost_price', 8500)
            ->set('selling_price', 25000)
            ->set('initial_stock', 12)
            ->set('minimum_stock', 4)
            ->set('unit', 'cup')
            ->call('saveProduct')
            ->assertHasNoErrors()
            ->assertSet('showProductModal', false);

        $product = Product::where('sku', 'SIG-LATTE')->first();
        $this->assertNotNull($product);
        $this->assertSame(12, $product->stock);
        $this->assertFalse(cache()->has('pos_active_products_count'));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => InventoryMovementType::OPENING_BALANCE->value,
            'quantity' => 12,
            'stock_before' => 0,
            'stock_after' => 12,
            'created_by' => $admin->id,
        ]);

        // Editing product updates pricing without changing stock
        $component
            ->call('openEditProductModal', $product->id)
            ->set('selling_price', 28000)
            ->set('initial_stock', 999)
            ->call('saveProduct')
            ->assertHasNoErrors();

        $this->assertSame(28000, $product->fresh()->selling_price);
        $this->assertSame(12, $product->fresh()->stock);

        // Toggle active status
        $component->call('toggleProductActive', $product->id);
        $this->assertFalse($product->fresh()->is_active);
    }
}

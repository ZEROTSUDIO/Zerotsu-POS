<?php

namespace Tests\Feature;

use App\Enums\InventoryMovementType;
use App\Enums\UserRole;
use App\Livewire\Admin\MenuManager;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_admin_can_crud_categories_with_auto_slug_default_unit_and_product_thumbnail(): void
    {
        Storage::fake('public_direct');

        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->actingAs($admin);

        cache()->put('pos_active_categories', 'stale', 300);
        cache()->put('pos_active_products_count', 99, 300);

        $component = Livewire::test(MenuManager::class)
            ->call('openCreateCategoryModal')
            ->set('categoryName', 'Hot Drinks')
            ->set('categoryDefaultUnit', 'cup')
            ->set('categoryDescription', 'Hot espresso drinks')
            ->call('saveCategory')
            ->assertHasNoErrors()
            ->assertSet('showCategoryModal', false);

        $hotCategory = Category::where('slug', 'hot-drinks')->first();
        $this->assertNotNull($hotCategory);
        $this->assertSame('cup', $hotCategory->default_unit);
        $this->assertFalse(cache()->has('pos_active_categories'));

        // Creating second category with same name produces unique slug (-2)
        $component
            ->call('openCreateCategoryModal')
            ->set('categoryName', 'Hot Drinks')
            ->set('categoryDefaultUnit', 'bottle')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $secondCategory = Category::where('slug', 'hot-drinks-2')->first();
        $this->assertNotNull($secondCategory);

        // Selecting second category auto-fills 'bottle', and manual override stays editable
        $fakePhoto = UploadedFile::fake()->image('coffee.png', 600, 900);

        $component
            ->call('openCreateProductModal')
            ->set('category_id', $secondCategory->id)
            ->assertSet('unit', 'bottle')
            ->set('unit', 'can') // manual override
            ->set('sku', 'sig-latte')
            ->set('name', 'Zerotsu Signature Latte')
            ->set('cost_price', 8500)
            ->set('selling_price', 25000)
            ->set('initial_stock', 12)
            ->set('minimum_stock', 4)
            ->set('image', $fakePhoto)
            ->call('saveProduct')
            ->assertHasNoErrors()
            ->assertSet('showProductModal', false);

        $product = Product::where('sku', 'SIG-LATTE')->first();
        $this->assertNotNull($product);
        $this->assertSame('can', $product->unit);
        $this->assertSame(12, $product->stock);
        $this->assertNotNull($product->image_path);
        Storage::disk('public_direct')->assertExists($product->image_path);
        $this->assertFalse(cache()->has('pos_active_products_count'));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => InventoryMovementType::OPENING_BALANCE->value,
            'quantity' => 12,
            'stock_before' => 0,
            'stock_after' => 12,
            'created_by' => $admin->id,
        ]);

        // Editing product updates pricing and can remove thumbnail cleanly
        $oldImagePath = $product->image_path;
        $component
            ->call('openEditProductModal', $product->id)
            ->set('selling_price', 28000)
            ->set('initial_stock', 999)
            ->call('markRemoveExistingImage')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $this->assertSame(28000, $product->fresh()->selling_price);
        $this->assertSame(12, $product->fresh()->stock);
        $this->assertNull($product->fresh()->image_path);
        Storage::disk('public_direct')->assertMissing($oldImagePath);

        // Toggle active status
        $component->call('toggleProductActive', $product->id);
        $this->assertFalse($product->fresh()->is_active);
    }
}

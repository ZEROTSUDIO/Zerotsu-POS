<?php

namespace App\Livewire\Admin;

use App\Enums\InventoryMovementType;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Admin // Menu & Categories')]
class MenuManager extends Component
{
    use WithFileUploads;

    public string $activeTab = 'products'; // 'products' | 'categories'

    // Filters
    public string $search = '';
    public string $categoryFilter = 'all';
    public string $statusFilter = 'all'; // 'all' | 'active' | 'inactive'

    // Product Modal State
    public bool $showProductModal = false;
    public ?int $editingProductId = null;
    public ?int $category_id = null;
    public string $sku = '';
    public string $name = '';
    public string $description = '';
    public int $cost_price = 0;
    public int $selling_price = 0;
    public int $initial_stock = 0;
    public int $minimum_stock = 5;
    public string $unit = 'cup';
    public bool $is_active = true;
    public $image = null;
    public ?string $existingImagePath = null;
    public bool $removeExistingImage = false;

    // Category Modal State
    public bool $showCategoryModal = false;
    public ?int $editingCategoryId = null;
    public string $categoryName = '';
    public string $categoryDefaultUnit = 'cup';
    public string $categoryDescription = '';
    public bool $categoryIsActive = true;

    public ?string $feedbackMessage = null;

    public function switchTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['products', 'categories'], true) ? $tab : 'products';
    }

    // ══════════════════════════════════════════════════════════
    // PRODUCT CRUD
    // ══════════════════════════════════════════════════════════

    public function openCreateProductModal(): void
    {
        $this->resetValidation();
        $this->editingProductId = null;
        $firstCategory = $this->allCategories->first();
        $this->category_id = $firstCategory?->id;
        $this->sku = '';
        $this->name = '';
        $this->description = '';
        $this->cost_price = 0;
        $this->selling_price = 0;
        $this->initial_stock = 0;
        $this->minimum_stock = 5;
        $this->unit = $firstCategory?->default_unit ?: 'cup';
        $this->is_active = true;
        $this->image = null;
        $this->existingImagePath = null;
        $this->removeExistingImage = false;
        $this->showProductModal = true;
    }

    public function openEditProductModal(int $productId): void
    {
        $this->resetValidation();
        $product = Product::findOrFail($productId);

        $this->editingProductId = $product->id;
        $this->category_id = $product->category_id;
        $this->sku = $product->sku;
        $this->name = $product->name;
        $this->description = (string) ($product->description ?? '');
        $this->cost_price = $product->cost_price;
        $this->selling_price = $product->selling_price;
        $this->initial_stock = $product->stock;
        $this->minimum_stock = $product->minimum_stock;
        $this->unit = $product->unit;
        $this->is_active = (bool) $product->is_active;
        $this->image = null;
        $this->existingImagePath = $product->image_path;
        $this->removeExistingImage = false;
        $this->showProductModal = true;
    }

    public function updatedCategoryId($value): void
    {
        if ($this->editingProductId !== null || empty($value)) {
            return;
        }

        $category = Category::find((int) $value);
        if ($category && !empty($category->default_unit)) {
            $this->unit = $category->default_unit;
        }
    }

    public function clearUploadedImage(): void
    {
        $this->image = null;
    }

    public function markRemoveExistingImage(): void
    {
        $this->removeExistingImage = true;
        $this->existingImagePath = null;
        $this->image = null;
    }

    public function closeProductModal(): void
    {
        $this->showProductModal = false;
        $this->editingProductId = null;
        $this->image = null;
        $this->existingImagePath = null;
        $this->removeExistingImage = false;
        $this->resetValidation();
    }

    public function saveProduct(): void
    {
        $this->sku = strtoupper(trim($this->sku));
        $isEditing = $this->editingProductId !== null;

        $rules = [
            'category_id' => ['nullable', 'exists:categories,id'],
            'sku' => [
                'required',
                'string',
                'max:40',
                Rule::unique('products', 'sku')->ignore($this->editingProductId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (!$isEditing) {
            $rules['initial_stock'] = ['required', 'integer', 'min:0'];
        }

        $validated = $this->validate($rules);

        DB::transaction(function () use ($validated, $isEditing) {
            if ($isEditing) {
                $product = Product::findOrFail($this->editingProductId);
                $imagePath = $this->resolveProductImagePath($product->image_path);

                $product->update([
                    'category_id' => $validated['category_id'] ?: null,
                    'sku' => $validated['sku'],
                    'name' => trim($validated['name']),
                    'description' => trim((string) ($validated['description'] ?? '')) ?: null,
                    'cost_price' => (int) $validated['cost_price'],
                    'selling_price' => (int) $validated['selling_price'],
                    'minimum_stock' => (int) $validated['minimum_stock'],
                    'unit' => trim($validated['unit']),
                    'image_path' => $imagePath,
                    'is_active' => (bool) $this->is_active,
                ]);
                $this->feedbackMessage = "Menu [{$product->sku}] {$product->name} berhasil diperbarui.";
            } else {
                $openingStock = (int) $validated['initial_stock'];
                $imagePath = $this->resolveProductImagePath(null);

                $product = Product::create([
                    'category_id' => $validated['category_id'] ?: null,
                    'sku' => $validated['sku'],
                    'name' => trim($validated['name']),
                    'description' => trim((string) ($validated['description'] ?? '')) ?: null,
                    'cost_price' => (int) $validated['cost_price'],
                    'selling_price' => (int) $validated['selling_price'],
                    'stock' => $openingStock,
                    'minimum_stock' => (int) $validated['minimum_stock'],
                    'unit' => trim($validated['unit']),
                    'image_path' => $imagePath,
                    'is_active' => (bool) $this->is_active,
                ]);

                if ($openingStock > 0) {
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'type' => InventoryMovementType::OPENING_BALANCE,
                        'quantity' => $openingStock,
                        'stock_before' => 0,
                        'stock_after' => $openingStock,
                        'note' => "Stok awal menu [{$product->sku}] via Admin",
                        'created_by' => auth()->id(),
                    ]);
                }

                $this->feedbackMessage = "Menu baru [{$product->sku}] {$product->name} berhasil ditambahkan.";
            }
        });

        $this->clearPosCatalogCache();
        $this->closeProductModal();
        unset($this->products, $this->stats);
    }

    protected function resolveProductImagePath(?string $currentPath): ?string
    {
        $disk = Storage::disk('public_direct');

        if ($this->image) {
            if ($currentPath && $disk->exists($currentPath)) {
                $disk->delete($currentPath);
            }

            if (extension_loaded('gd')) {
                $filename = 'products/' . Str::ulid() . '.webp';
                $encoded = ImageManager::gd()
                    ->read($this->image->getRealPath())
                    ->scaleDown(width: 480, height: 480)
                    ->toWebp(82);

                $disk->put($filename, (string) $encoded);
                return $filename;
            }

            return $this->image->store('products', 'public_direct');
        }

        if ($this->removeExistingImage) {
            if ($currentPath && $disk->exists($currentPath)) {
                $disk->delete($currentPath);
            }
            return null;
        }

        return $currentPath;
    }

    public function toggleProductActive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['is_active' => !$product->is_active]);

        $this->clearPosCatalogCache();
        $label = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->feedbackMessage = "Menu [{$product->sku}] {$product->name} {$label}.";
        unset($this->products, $this->stats);
    }

    #[Computed]
    public function marginPreview(): array
    {
        $margin = $this->selling_price - $this->cost_price;
        $percent = $this->selling_price > 0
            ? round(($margin / $this->selling_price) * 100, 1)
            : 0.0;

        return [
            'amount' => $margin,
            'percent' => $percent,
        ];
    }

    // ══════════════════════════════════════════════════════════
    // CATEGORY CRUD (AUTO-SLUG + DEFAULT UNIT)
    // ══════════════════════════════════════════════════════════

    public function openCreateCategoryModal(): void
    {
        $this->resetValidation();
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->categoryDefaultUnit = 'cup';
        $this->categoryDescription = '';
        $this->categoryIsActive = true;
        $this->showCategoryModal = true;
    }

    public function openEditCategoryModal(int $categoryId): void
    {
        $this->resetValidation();
        $category = Category::findOrFail($categoryId);

        $this->editingCategoryId = $category->id;
        $this->categoryName = $category->name;
        $this->categoryDefaultUnit = $category->default_unit ?: 'cup';
        $this->categoryDescription = (string) ($category->description ?? '');
        $this->categoryIsActive = (bool) $category->is_active;
        $this->showCategoryModal = true;
    }

    public function closeCategoryModal(): void
    {
        $this->showCategoryModal = false;
        $this->editingCategoryId = null;
        $this->resetValidation();
    }

    public function saveCategory(): void
    {
        $validated = $this->validate([
            'categoryName' => ['required', 'string', 'max:100'],
            'categoryDefaultUnit' => ['required', 'string', 'max:30'],
            'categoryDescription' => ['nullable', 'string', 'max:500'],
            'categoryIsActive' => ['boolean'],
        ]);

        $cleanName = trim($validated['categoryName']);
        $slug = $this->generateUniqueCategorySlug($cleanName, $this->editingCategoryId);

        if ($this->editingCategoryId) {
            $category = Category::findOrFail($this->editingCategoryId);
            $category->update([
                'name' => $cleanName,
                'slug' => $slug,
                'default_unit' => trim($validated['categoryDefaultUnit']),
                'description' => trim((string) ($validated['categoryDescription'] ?? '')) ?: null,
                'is_active' => (bool) $this->categoryIsActive,
            ]);
            $this->feedbackMessage = "Kategori [{$category->name}] berhasil diperbarui.";
        } else {
            $category = Category::create([
                'name' => $cleanName,
                'slug' => $slug,
                'default_unit' => trim($validated['categoryDefaultUnit']),
                'description' => trim((string) ($validated['categoryDescription'] ?? '')) ?: null,
                'is_active' => (bool) $this->categoryIsActive,
            ]);
            $this->feedbackMessage = "Kategori baru [{$category->name}] berhasil ditambahkan.";
        }

        $this->clearPosCatalogCache();
        $this->closeCategoryModal();
        unset($this->allCategories, $this->categories, $this->products, $this->stats);
    }

    protected function generateUniqueCategorySlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function toggleCategoryActive(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $category->update(['is_active' => !$category->is_active]);

        $this->clearPosCatalogCache();
        $label = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->feedbackMessage = "Kategori [{$category->name}] {$label}.";
        unset($this->allCategories, $this->categories, $this->stats);
    }

    // ══════════════════════════════════════════════════════════
    // COMPUTED QUERIES & CACHE INVALIDATION
    // ══════════════════════════════════════════════════════════

    protected function clearPosCatalogCache(): void
    {
        cache()->forget('pos_active_categories');
        cache()->forget('pos_active_products_count');
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total_products' => Product::count(),
            'active_products' => Product::where('is_active', true)->count(),
            'low_stock' => Product::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->count(),
            'categories' => Category::where('is_active', true)->count(),
        ];
    }

    #[Computed]
    public function allCategories()
    {
        return Category::orderBy('name')->get();
    }

    #[Computed]
    public function categories()
    {
        $term = trim($this->search);

        return Category::withCount('products')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                });
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function products()
    {
        $term = trim($this->search);

        return Product::with('category')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%");
                });
            })
            ->when($this->categoryFilter !== 'all', fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.menu-manager');
    }
}

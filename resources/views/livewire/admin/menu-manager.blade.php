<div class="max-w-6xl mx-auto space-y-5">

    <!-- Page Header & Tab Switcher -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="font-mono text-[10px] font-bold text-[#7C3AED] uppercase tracking-widest">
                CATALOG // MENU &amp; CATEGORIES
            </div>
            <h1 class="font-display text-3xl tracking-wide uppercase text-[#0A090D]">
                MENU ITEMS &amp; PRICING
            </h1>
        </div>

        <div class="flex items-center gap-2 font-mono">
            <button
                type="button"
                wire:click="openCreateCategoryModal"
                class="btn-outline !py-2.5 !px-3.5 text-xs bg-white shadow-[3px_3px_0_#0A090D]"
            >
                + CATEGORY
            </button>
            <button
                type="button"
                wire:click="openCreateProductModal"
                class="btn-solid !py-2.5 !px-4 text-xs !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[4px_4px_0_#0A090D]"
            >
                + ADD MENU ITEM
            </button>
        </div>
    </div>

    @if ($feedbackMessage)
        <div class="p-3 bg-[#ECFDF5] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] flex items-center justify-between font-mono text-xs text-[#065F46]">
            <span><strong>OK:</strong> {{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="font-bold">[✕]</button>
        </div>
    @endif

    <!-- KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 font-mono">
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">TOTAL MENU</div>
            <div class="font-display text-2xl text-[#0A090D] mt-1">{{ $this->stats['total_products'] }}</div>
        </div>
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">ACTIVE IN POS</div>
            <div class="font-display text-2xl text-[#7C3AED] mt-1">{{ $this->stats['active_products'] }}</div>
        </div>
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">LOW STOCK ALERTS</div>
            <div class="font-display text-2xl {{ $this->stats['low_stock'] > 0 ? 'text-red-600' : 'text-[#10B981]' }} mt-1">
                {{ $this->stats['low_stock'] }}
            </div>
        </div>
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">ACTIVE CATEGORIES</div>
            <div class="font-display text-2xl text-[#0A090D] mt-1">{{ $this->stats['categories'] }}</div>
        </div>
    </div>

    <!-- Tabs & Filters -->
    <div class="p-3 bg-white border-2 border-[#0A090D] shadow-[4px_4px_0_#0A090D] flex flex-col lg:flex-row lg:items-center justify-between gap-3 font-mono text-xs">
        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="switchTab('products')"
                class="px-3.5 py-2 border-2 border-[#0A090D] font-bold text-xs {{ $activeTab === 'products' ? 'bg-[#0A0812] text-white shadow-[2px_2px_0_#7C3AED]' : 'bg-[#F4F1FA] text-[#0A090D]' }}"
            >
                PRODUCTS ({{ $this->products->count() }})
            </button>
            <button
                type="button"
                wire:click="switchTab('categories')"
                class="px-3.5 py-2 border-2 border-[#0A090D] font-bold text-xs {{ $activeTab === 'categories' ? 'bg-[#0A0812] text-white shadow-[2px_2px_0_#7C3AED]' : 'bg-[#F4F1FA] text-[#0A090D]' }}"
            >
                CATEGORIES ({{ $this->categories->count() }})
            </button>
        </div>

        <div class="flex flex-col sm:flex-row gap-2 flex-1 lg:max-w-2xl">
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                placeholder="{{ $activeTab === 'products' ? 'Search menu name or SKU...' : 'Search category...' }}"
                class="input-brutal flex-1 !py-2 text-xs font-bold"
            >
            @if ($activeTab === 'products')
                <select wire:model.live="categoryFilter" class="input-brutal !py-2 text-xs font-bold sm:w-44">
                    <option value="all">ALL CATEGORIES</option>
                    @foreach ($this->allCategories as $cat)
                        <option value="{{ $cat->id }}">{{ strtoupper($cat->name) }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="statusFilter" class="input-brutal !py-2 text-xs font-bold sm:w-36">
                <option value="all">ALL STATUS</option>
                <option value="active">ACTIVE ONLY</option>
                <option value="inactive">INACTIVE</option>
            </select>
        </div>
    </div>

    <!-- PRODUCTS TABLE -->
    @if ($activeTab === 'products')
        <div class="bg-white border-2 border-[#0A090D] shadow-[6px_6px_0_#0A090D] overflow-hidden">
            <div class="title-bar !py-2.5 !px-4">
                <span>MENU CATALOG ({{ $this->products->count() }})</span>
                <span class="badge-lilac !text-[9px] !py-0.5 !px-2">POS SYNCED</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse font-mono text-xs">
                    <thead>
                        <tr class="bg-[#F4F1FA] border-b-2 border-[#0A090D] text-[10px] text-[#8C849B] uppercase">
                            <th class="p-3">SKU &amp; Item</th>
                            <th class="p-3">Category</th>
                            <th class="p-3">HPP / Price / Margin</th>
                            <th class="p-3">Stock</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#0A090D]/15">
                        @forelse ($this->products as $product)
                            @php
                                $margin = $product->selling_price - $product->cost_price;
                                $marginPct = $product->selling_price > 0 ? round(($margin / $product->selling_price) * 100, 1) : 0;
                            @endphp
                            <tr class="hover:bg-[#F4F1FA]/60">
                                <td class="p-3">
                                    <div class="flex items-center gap-3">
                                        <div
                                            style="width: 44px; height: 44px; min-width: 44px; max-width: 44px; max-height: 44px;"
                                            class="w-11 h-11 bg-[#F4F1FA] border border-[#0A090D] flex items-center justify-center flex-shrink-0 overflow-hidden"
                                        >
                                            @if ($product->image_path)
                                                <img
                                                    src="{{ asset('storage/' . ltrim($product->image_path, '/')) }}"
                                                    alt="{{ $product->name }}"
                                                    width="40"
                                                    height="40"
                                                    style="width: 40px; height: 40px; max-width: 40px; max-height: 40px; object-fit: contain;"
                                                    class="object-contain p-0.5"
                                                >
                                            @else
                                                <span class="text-[9px] font-bold text-[#8C849B]">SVG</span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[10px] font-bold text-[#7C3AED]">{{ $product->sku }}</div>
                                            <div class="font-bold text-sm font-body text-[#0A090D]">{{ $product->name }}</div>
                                            @if ($product->description)
                                                <div class="text-[10px] text-[#8C849B] truncate max-w-xs">{{ $product->description }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3">
                                    <span class="badge-white !text-[9px] !py-0.5 !px-2">
                                        {{ $product->category?->name ?? 'Uncategorized' }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    <div class="font-bold text-[#0A090D]">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</div>
                                    <div class="text-[10px] text-[#8C849B]">
                                        HPP: Rp {{ number_format($product->cost_price, 0, ',', '.') }}
                                        · <span class="{{ $margin >= 0 ? 'text-[#10B981]' : 'text-red-600' }} font-bold">{{ $marginPct }}%</span>
                                    </div>
                                </td>
                                <td class="p-3">
                                    <span class="font-bold {{ $product->isLowStock() ? 'text-red-600' : 'text-[#0A090D]' }}">
                                        {{ $product->stock }} {{ $product->unit }}
                                    </span>
                                    <div class="text-[10px] text-[#8C849B]">Min: {{ $product->minimum_stock }}</div>
                                </td>
                                <td class="p-3">
                                    @if ($product->is_active)
                                        <span class="badge-green !text-[9px] !py-0.5 !px-2">ACTIVE</span>
                                    @else
                                        <span class="badge-red !text-[9px] !py-0.5 !px-2">HIDDEN</span>
                                    @endif
                                </td>
                                <td class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="openEditProductModal({{ $product->id }})"
                                        class="px-2.5 py-1 bg-white hover:bg-[#DDD6FE] text-[#0A090D] border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px]"
                                    >
                                        EDIT
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="toggleProductActive({{ $product->id }})"
                                        class="px-2.5 py-1 border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px] {{ $product->is_active ? 'bg-[#FFF2F2] hover:bg-[#FF5C5C]' : 'bg-[#ECFDF5] hover:bg-[#4EE085]' }}"
                                    >
                                        {{ $product->is_active ? 'HIDE' : 'SHOW' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-[#8C849B]">
                                    Belum ada menu yang cocok dengan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- CATEGORIES TABLE -->
        <div class="bg-white border-2 border-[#0A090D] shadow-[6px_6px_0_#0A090D] overflow-hidden">
            <div class="title-bar !py-2.5 !px-4">
                <span>MENU CATEGORIES ({{ $this->categories->count() }})</span>
                <span class="badge-lilac !text-[9px] !py-0.5 !px-2">POS TABS</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse font-mono text-xs">
                    <thead>
                        <tr class="bg-[#F4F1FA] border-b-2 border-[#0A090D] text-[10px] text-[#8C849B] uppercase">
                            <th class="p-3">Category Name</th>
                            <th class="p-3">Default Unit</th>
                            <th class="p-3">Auto Slug</th>
                            <th class="p-3">Products</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#0A090D]/15">
                        @forelse ($this->categories as $cat)
                            <tr class="hover:bg-[#F4F1FA]/60">
                                <td class="p-3">
                                    <div class="font-bold text-sm font-body text-[#0A090D]">{{ $cat->name }}</div>
                                    @if ($cat->description)
                                        <div class="text-[10px] text-[#8C849B]">{{ $cat->description }}</div>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <span class="badge-white !text-[9px] !py-0.5 !px-2">{{ strtoupper($cat->default_unit ?: 'cup') }}</span>
                                </td>
                                <td class="p-3 text-[#7C3AED] font-bold">{{ $cat->slug }}</td>
                                <td class="p-3 font-bold">{{ $cat->products_count }} items</td>
                                <td class="p-3">
                                    @if ($cat->is_active)
                                        <span class="badge-green !text-[9px] !py-0.5 !px-2">ACTIVE</span>
                                    @else
                                        <span class="badge-red !text-[9px] !py-0.5 !px-2">HIDDEN</span>
                                    @endif
                                </td>
                                <td class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="openEditCategoryModal({{ $cat->id }})"
                                        class="px-2.5 py-1 bg-white hover:bg-[#DDD6FE] text-[#0A090D] border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px]"
                                    >
                                        EDIT
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="toggleCategoryActive({{ $cat->id }})"
                                        class="px-2.5 py-1 border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px] {{ $cat->is_active ? 'bg-[#FFF2F2] hover:bg-[#FF5C5C]' : 'bg-[#ECFDF5] hover:bg-[#4EE085]' }}"
                                    >
                                        {{ $cat->is_active ? 'HIDE' : 'SHOW' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-[#8C849B]">
                                    Belum ada kategori.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- CREATE / EDIT PRODUCT MODAL -->
    @if ($showProductModal)
        <div wire:key="modal-admin-product" class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-xl bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh]">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <span>{{ $editingProductId ? 'EDIT MENU ITEM // #' . $editingProductId : 'NEW MENU ITEM // CATALOG' }}</span>
                    <button type="button" wire:click="closeProductModal" class="text-white hover:text-[#C06BF0] font-bold">[✕]</button>
                </div>

                <form wire:submit="saveProduct" class="p-5 overflow-y-auto space-y-3.5 font-mono text-xs">
                    <!-- Thumbnail Upload & Framed Preview -->
                    <div class="p-3 bg-[#F4F1FA] border-1.5 border-[#0A090D] flex flex-col sm:flex-row items-center gap-3.5">
                        <div
                            style="width: 96px; height: 96px; min-width: 96px; max-width: 96px; max-height: 96px;"
                            class="w-24 h-24 bg-white border border-[#0A090D] flex items-center justify-center relative overflow-hidden flex-shrink-0"
                        >
                            <div class="absolute inset-0 halftone opacity-25"></div>
                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" alt="Preview" style="max-width: 88px; max-height: 88px; object-fit: contain;" class="relative z-10 object-contain p-1">
                            @elseif ($existingImagePath)
                                <img src="{{ asset('storage/' . ltrim($existingImagePath, '/')) }}" alt="Current Thumbnail" style="max-width: 88px; max-height: 88px; object-fit: contain;" class="relative z-10 object-contain p-1">
                            @else
                                <span class="relative z-10 text-[10px] font-bold text-[#8C849B] text-center px-1">NO PHOTO<br>(SVG)</span>
                            @endif
                        </div>

                        <div class="flex-1 w-full space-y-1.5">
                            <label class="block text-[10px] font-bold text-[#0A090D]">
                                THUMBNAIL IMAGE (OPTIONAL · MAX 2MB · AUTO-SCALED)
                            </label>
                            <input
                                type="file"
                                wire:model="image"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-[11px] file:mr-2 file:py-1 file:px-2.5 file:border file:border-[#0A090D] file:bg-white file:text-[#0A090D] file:font-bold hover:file:bg-[#DDD6FE]"
                            >
                            <div wire:loading wire:target="image" class="text-[10px] text-[#7C3AED] font-bold">
                                Mengunggah preview gambar...
                            </div>
                            @error('image') <span class="text-red-600 text-[10px] block">{{ $message }}</span> @enderror

                            <div class="flex gap-2">
                                @if ($image)
                                    <button type="button" wire:click="clearUploadedImage" class="text-[10px] font-bold text-red-600 underline">
                                        [BATALKAN PILIHAN]
                                    </button>
                                @elseif ($existingImagePath)
                                    <button type="button" wire:click="markRemoveExistingImage" class="text-[10px] font-bold text-red-600 underline">
                                        [HAPUS GAMBAR &amp; PAKAI SVG]
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">SKU *</label>
                            <input type="text" wire:model="sku" placeholder="KOP-01" class="input-brutal w-full !py-2 text-xs font-bold uppercase">
                            @error('sku') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">MENU NAME *</label>
                            <input type="text" wire:model="name" placeholder="Kopi Susu Gula Aren" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('name') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">CATEGORY</label>
                            <select wire:model.live="category_id" class="input-brutal w-full !py-2 text-xs font-bold">
                                <option value="">-- Uncategorized --</option>
                                @foreach ($this->allCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->default_unit ?: 'cup' }})</option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">UNIT (AUTO FROM CATEGORY · EDITABLE) *</label>
                            <input type="text" wire:model="unit" placeholder="cup / pcs / bottle" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('unit') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">COST PRICE / HPP (IDR) *</label>
                            <input type="number" wire:model.live.debounce.150ms="cost_price" min="0" step="500" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('cost_price') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">SELLING PRICE (IDR) *</label>
                            <input type="number" wire:model.live.debounce.150ms="selling_price" min="0" step="500" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('selling_price') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Live Margin Preview -->
                    <div class="p-2.5 bg-[#F4F1FA] border border-[#0A090D] flex items-center justify-between text-[11px]">
                        <span class="text-[#8C849B] font-bold">ESTIMATED MARGIN PER UNIT:</span>
                        <span class="font-bold {{ $this->marginPreview['amount'] >= 0 ? 'text-[#10B981]' : 'text-red-600' }}">
                            Rp {{ number_format($this->marginPreview['amount'], 0, ',', '.') }} ({{ $this->marginPreview['percent'] }}%)
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">
                                {{ $editingProductId ? 'CURRENT STOCK (ADJUST IN INVENTORY)' : 'INITIAL OPENING STOCK *' }}
                            </label>
                            <input
                                type="number"
                                wire:model="initial_stock"
                                min="0"
                                {{ $editingProductId ? 'disabled' : '' }}
                                class="input-brutal w-full !py-2 text-xs font-bold {{ $editingProductId ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}"
                            >
                            @error('initial_stock') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">MINIMUM STOCK ALERT *</label>
                            <input type="number" wire:model="minimum_stock" min="0" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('minimum_stock') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-[#8C849B] mb-1">DESCRIPTION (OPTIONAL)</label>
                        <textarea wire:model="description" rows="2" class="input-brutal w-full !py-2 text-xs"></textarea>
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold">
                            <input type="checkbox" wire:model="is_active" class="checkbox-custom">
                            <span>Show item on active POS terminal</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t-2 border-[#0A090D] flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeProductModal" class="btn-outline !py-2 !px-4 text-xs font-bold">
                            BATAL
                        </button>
                        <button type="submit" class="btn-solid !py-2 !px-4 text-xs !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[3px_3px_0_#0A090D]">
                            {{ $editingProductId ? 'SIMPAN PERUBAHAN' : 'TAMBAH MENU' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- CREATE / EDIT CATEGORY MODAL -->
    @if ($showCategoryModal)
        <div wire:key="modal-admin-category" class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-md bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <span>{{ $editingCategoryId ? 'EDIT CATEGORY // #' . $editingCategoryId : 'NEW CATEGORY // POS RAIL' }}</span>
                    <button type="button" wire:click="closeCategoryModal" class="text-white hover:text-[#C06BF0] font-bold">[✕]</button>
                </div>

                <form wire:submit="saveCategory" class="p-5 space-y-3.5 font-mono text-xs">
                    <div>
                        <label class="block text-[10px] font-bold text-[#8C849B] mb-1">CATEGORY NAME *</label>
                        <input type="text" wire:model="categoryName" placeholder="e.g. Hot Drinks" class="input-brutal w-full !py-2 text-xs font-bold">
                        <div class="text-[9px] text-[#8C849B] mt-1">Slug URL dibuat otomatis (mis. Hot Drinks → hot-drinks).</div>
                        @error('categoryName') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-[#8C849B] mb-1">DEFAULT UNIT FOR ITEMS IN THIS CATEGORY *</label>
                        <input type="text" wire:model="categoryDefaultUnit" placeholder="cup / pcs / porsi / bottle" class="input-brutal w-full !py-2 text-xs font-bold">
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            @foreach (['cup', 'bottle', 'pcs', 'porsi', 'pack'] as $presetUnit)
                                <button
                                    type="button"
                                    wire:click="$set('categoryDefaultUnit', '{{ $presetUnit }}')"
                                    class="px-2 py-0.5 border border-[#0A090D] text-[10px] font-bold {{ $categoryDefaultUnit === $presetUnit ? 'bg-[#7C3AED] text-white' : 'bg-[#F4F1FA] text-[#0A090D]' }}"
                                >
                                    {{ strtoupper($presetUnit) }}
                                </button>
                            @endforeach
                        </div>
                        @error('categoryDefaultUnit') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-[#8C849B] mb-1">DESCRIPTION (OPTIONAL)</label>
                        <textarea wire:model="categoryDescription" rows="2" class="input-brutal w-full !py-2 text-xs"></textarea>
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold">
                            <input type="checkbox" wire:model="categoryIsActive" class="checkbox-custom">
                            <span>Active category tab in POS</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t-2 border-[#0A090D] flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeCategoryModal" class="btn-outline !py-2 !px-4 text-xs font-bold">
                            BATAL
                        </button>
                        <button type="submit" class="btn-solid !py-2 !px-4 text-xs !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[3px_3px_0_#0A090D]">
                            {{ $editingCategoryId ? 'SIMPAN KATEGORI' : 'BUAT KATEGORI' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>

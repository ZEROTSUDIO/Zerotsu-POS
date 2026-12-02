<div class="flex-1 flex flex-col md:flex-row overflow-hidden relative">

    <!-- ══════════════════════════════════════════════════════════
         LEFT PANEL: PRODUCT CATALOG VIEWPORT (65% on Desktop)
         ══════════════════════════════════════════════════════════ -->
    <section class="flex-1 flex flex-col min-w-0 bg-[#F4F1FA] border-r-2 border-[#0A090D] overflow-hidden">
        
        <!-- Search & Filter Header Strip -->
        <div class="p-3 bg-white border-b-2 border-[#0A090D] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 flex-shrink-0">
            <!-- Search Bar (Targeted by F2 Shortcut, Real-Time Debounce) -->
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#8C849B]">
                    <svg class="w-4 h-4 text-[#0A090D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input 
                    type="text" 
                    id="pos-product-search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Search menu or SKU... (Press F2)"
                    class="input-brutal w-full pl-9 pr-14 text-xs font-mono font-bold"
                    autocomplete="off"
                >
                <div class="absolute inset-y-0 right-0 pr-2 flex items-center gap-1">
                    @if (strlen($search) > 0)
                        <button 
                            type="button" 
                            wire:click="clearSearch"
                            class="w-5 h-5 flex items-center justify-center bg-[#0A090D] hover:bg-[#7C3AED] text-white text-[10px] font-mono font-bold"
                            title="Clear search"
                        >
                            ✕
                        </button>
                    @endif
                    <span class="hotkey-pill !text-[9px] !py-0.5 !px-1.5">[F2]</span>
                </div>
            </div>

            <!-- Telemetry Stats Badge -->
            <div class="flex items-center gap-2 flex-shrink-0">
                <div class="tag-block tag-dark !text-[10px] !py-1.5 !px-2.5">
                    <span class="text-[#C06BF0] font-bold">{{ count($products) }}</span> 
                    {{ strlen($search) > 0 ? 'MATCHED' : 'ITEMS READY' }}
                </div>
                <div class="tag-block tag-outline !text-[10px] !py-1.5 !px-2.5 bg-white">
                    <span class="font-bold">{{ $categories->count() }}</span> CATEGORIES
                </div>
            </div>
        </div>

        <!-- Dynamic Category Navigation Rail -->
        <div class="px-3 py-2 bg-[#FFFFFF] border-b-2 border-[#0A090D] flex items-center gap-2 overflow-x-auto flex-shrink-0 scrollbar-none">
            <!-- All Items Filter Button -->
            <button 
                type="button" 
                wire:click="selectCategory(null)"
                class="{{ $selectedCategory === null 
                    ? 'btn-solid !bg-[#7C3AED] text-white shadow-[3px_3px_0_#0A090D]' 
                    : 'btn-outline bg-white hover:bg-[#F4F1FA] text-[#0A090D] shadow-[2px_2px_0_#0A090D]' }} 
                    !py-1.5 !px-3 !text-[11px] font-mono font-bold flex items-center gap-1.5 transition-transform"
            >
                <span>ALL ITEMS</span>
                <span class="{{ $selectedCategory === null ? 'bg-[#5B1AA0] text-white' : 'bg-[#F4F1FA] text-[#0A090D]' }} px-1.5 py-0.2 text-[9px] font-mono font-bold">
                    {{ $totalActiveProducts }}
                </span>
            </button>

            <!-- Dynamic Category List -->
            @foreach ($categories as $cat)
                <button 
                    type="button" 
                    wire:click="selectCategory({{ $cat->id }})"
                    class="{{ $selectedCategory === $cat->id 
                        ? 'btn-solid !bg-[#7C3AED] text-white shadow-[3px_3px_0_#0A090D]' 
                        : 'btn-outline bg-white hover:bg-[#F4F1FA] text-[#0A090D] shadow-[2px_2px_0_#0A090D]' }} 
                        !py-1.5 !px-3 !text-[11px] font-mono font-bold flex items-center gap-1.5 transition-transform"
                >
                    <span class="uppercase">{{ $cat->name }}</span>
                    <span class="{{ $selectedCategory === $cat->id ? 'bg-[#5B1AA0] text-white' : 'bg-[#F4F1FA] text-[#0A090D]' }} px-1.5 py-0.2 text-[9px] font-mono font-bold">
                        {{ $cat->products_count }}
                    </span>
                </button>
            @endforeach
        </div>

        <!-- Shift Closed Alert Banner -->
        @if (!$activeShiftId)
            <div class="mx-4 mt-3 p-2.5 bg-[#FEF3C7] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] flex items-center justify-between gap-3 text-xs font-mono text-[#0A090D]">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] animate-pulse flex-shrink-0"></span>
                    <span><strong>SHIFT BELUM DIBUKA:</strong> Buka shift kasir untuk memulai pencatatan laci & transaksi.</span>
                </div>
                <button
                    type="button"
                    wire:click="openShiftModalOrDrawer"
                    class="px-2.5 py-1 bg-[#7C3AED] hover:bg-[#5B1AA0] text-white font-bold text-[10px] border border-[#0A090D] shadow-[2px_2px_0_#0A090D] flex-shrink-0"
                >
                    [+ BUKA SHIFT]
                </button>
            </div>
        @endif

        <!-- Stock / Validation Feedback Banner -->
        @if ($feedbackMessage)
            <div class="mx-4 mt-3 p-2.5 bg-[#FFF2F2] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] flex items-center justify-between text-xs font-mono text-[#0A090D]">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#EF4444] animate-ping"></span>
                    <span><strong>ALERT:</strong> {{ $feedbackMessage }}</span>
                </div>
                <button 
                    type="button" 
                    wire:click="$set('feedbackMessage', null)" 
                    class="font-bold text-xs hover:text-red-700 ml-2"
                >
                    [DISMISS]
                </button>
            </div>
        @endif

        <!-- Catalog Product Grid Container (Scrollable) -->
        <div class="flex-1 overflow-y-auto p-4 min-h-0">

            @if ($products->isEmpty())
                <!-- Zero State: No Products Matching Search or Category -->
                <div class="panel-offset p-8 bg-white text-center max-w-md mx-auto my-12">
                    <div class="w-14 h-14 border-2 border-dashed border-[#0A090D] mx-auto flex items-center justify-center mb-3 text-[#0A090D]">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="font-display text-lg tracking-wide uppercase text-[#0A090D]">
                        No Items Found
                    </h3>
                    <p class="font-body text-xs text-[#4B4556] mt-1 mb-4">
                        @if (strlen($search) > 0)
                            No menu item matches "<strong>{{ $search }}</strong>" in <span class="font-bold">{{ $activeCategoryName }}</span>.
                        @else
                            No products are currently available in this category.
                        @endif
                    </p>
                    <div class="flex items-center justify-center gap-2">
                        @if (strlen($search) > 0)
                            <button 
                                type="button" 
                                wire:click="clearSearch"
                                class="btn-solid !py-1.5 !px-3 !text-[11px] shadow-[2px_2px_0_#0A090D]"
                            >
                                Clear Search Filter
                            </button>
                        @endif
                        @if ($selectedCategory !== null)
                            <button 
                                type="button" 
                                wire:click="selectCategory(null)"
                                class="btn-outline !py-1.5 !px-3 !text-[11px] shadow-[2px_2px_0_#0A090D]"
                            >
                                View All Items
                            </button>
                        @endif
                    </div>
                </div>
            @else
                <!-- Active Product Grid (Neobrutalist Cards with Snap-into-Focus Tilt) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3.5 pb-6">
                    @foreach ($products as $product)
                        @php
                            $isOutOfStock = $product->stock <= 0;
                            $isLowStock = $product->isLowStock() && !$isOutOfStock;
                            $tiltAngle = ($loop->iteration % 2 === 0) ? '1.2deg' : '-1.2deg';
                            $inCartQty = $cart[$product->id]['quantity'] ?? 0;
                        @endphp

                        <div 
                            style="--r: {{ $tiltAngle }};"
                            @if (!$isOutOfStock)
                                wire:click="addToCart({{ $product->id }})"
                            @endif
                            class="card-tilty p-3 flex flex-col justify-between select-none relative
                                {{ $isOutOfStock 
                                    ? 'opacity-65 grayscale cursor-not-allowed bg-[#E5E5E5]' 
                                    : 'cursor-pointer hover:bg-white bg-white active:translate-y-0 active:shadow-[2px_2px_0_#0A090D]' }}"
                        >
                            <!-- Out of Stock Slanted Washi Tape Badge -->
                            @if ($isOutOfStock)
                                <div class="badge-tape badge-tape-tr !bg-[#FF5C5C] !text-[#0A090D] !text-[9px] !py-0.5 !px-2">
                                    SOLD OUT
                                </div>
                            @elseif ($inCartQty > 0)
                                <!-- In-Cart Quantity Floating Tag -->
                                <div class="badge-tape badge-tape-tr !bg-[#7C3AED] !text-white !text-[9px] !py-0.5 !px-2 shadow-[2px_2px_0_#0A090D]">
                                    {{ $inCartQty }} IN CART
                                </div>
                            @endif

                            <div>
                                <!-- Top Metadata Strip: Category & SKU -->
                                <div class="flex items-center justify-between gap-1 mb-2">
                                    <span class="font-mono text-[9px] text-[#7C3AED] font-bold uppercase truncate">
                                        {{ $product->category?->name ?? 'General' }}
                                    </span>
                                    <span class="font-mono text-[9px] text-[#8C849B] font-bold">
                                        {{ $product->sku }}
                                    </span>
                                </div>

                                <!-- Architectural Character Art Box / Thumbnail or Icon Box -->
                                <div class="h-24 bg-[#F4F1FA] border border-[#0A090D] mb-2.5 flex items-center justify-center relative overflow-hidden group">
                                    <!-- Halftone Background Texture -->
                                    <div class="absolute inset-0 halftone opacity-30"></div>

                                    @if ($product->image_path)
                                        <img
                                            src="{{ asset('storage/' . ltrim($product->image_path, '/')) }}"
                                            alt="{{ $product->name }}"
                                            loading="lazy"
                                            style="max-height: 88px; max-width: 100%; object-fit: contain;"
                                            class="relative z-10 max-h-full max-w-full object-contain p-1 group-hover:scale-105 transition-transform"
                                        >
                                    @else
                                        <!-- Thematic Category SVG Glyph -->
                                        <div class="relative z-10 w-12 h-12 flex items-center justify-center text-[#0A090D] group-hover:scale-110 transition-transform">
                                            @if (str_contains(strtolower($product->category?->slug ?? ''), 'kopi'))
                                                <!-- Coffee Mug Glyph -->
                                                <svg class="w-8 h-8 text-[#7C3AED]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="1.8" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 1v3M10 1v3M14 1v3"/>
                                                </svg>
                                            @elseif (str_contains(strtolower($product->category?->slug ?? ''), 'snack') || str_contains(strtolower($product->category?->slug ?? ''), 'pastry'))
                                                <!-- Pastry / Cookie Glyph -->
                                                <svg class="w-8 h-8 text-[#C06BF0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="1.8" d="M12 2a10 10 0 100 20 10 10 0 000-20zm-3 7a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm6 3a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm-4 5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/>
                                                </svg>
                                            @else
                                                <!-- Beverage / Cold Drink Glyph -->
                                                <svg class="w-8 h-8 text-[#5B1AA0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                                </svg>
                                            @endif
                                        </div>
                                    @endif

                                    <!-- Quick "+ Add" Overlay Hint on Hover -->
                                    @if (!$isOutOfStock)
                                        <div class="absolute inset-0 bg-[#0A090D]/80 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <span class="badge-lilac !text-[10px] !py-1 !px-2.5">
                                                + ADD TO ORDER
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Product Title -->
                                <h4 class="font-display text-sm tracking-wide text-[#0A090D] uppercase leading-snug line-clamp-2" title="{{ $product->name }}">
                                    {{ $product->name }}
                                </h4>
                            </div>

                            <!-- Bottom Telemetry: Price & Live Stock Chip -->
                            <div class="mt-3 pt-2 border-t border-[#0A090D] flex items-center justify-between gap-1">
                                <span class="font-mono text-xs font-bold text-[#0A090D] tracking-tight">
                                    {{ $product->formatted_price }}
                                </span>

                                @if ($isOutOfStock)
                                    <span class="badge-red !text-[9px] !py-0.5 !px-1.5 font-mono">
                                        EMPTY
                                    </span>
                                @elseif ($isLowStock)
                                    <span class="badge-lilac !text-[9px] !py-0.5 !px-1.5 font-mono" title="Minimum Stock: {{ $product->minimum_stock }}">
                                        LOW: {{ $product->stock }}
                                    </span>
                                @else
                                    <span class="badge-dark !text-[9px] !py-0.5 !px-1.5 font-mono">
                                        STOCK: {{ $product->stock }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>

        <!-- Terminal Status Footer Bar -->
        <div class="p-2 bg-[#0A0812] text-white border-t-2 border-[#0A090D] flex items-center justify-between px-4 text-[10px] font-mono flex-shrink-0">
            <div class="flex items-center gap-3">
                <span class="text-[#DDD6FE]">SYS: <strong class="text-[#C06BF0]">LARAVEL 12 + LIVEWIRE 3.7</strong></span>
                <span class="text-[#38225C]">|</span>
                <span class="text-[#DDD6FE]">CATEGORY: <strong class="text-white">{{ $activeCategoryName }}</strong></span>
            </div>
            <div class="text-[#DDD6FE] flex items-center gap-2">
                <button
                    type="button"
                    wire:click="openOrderHistoryModal"
                    class="px-2 py-0.5 bg-[#140C24] hover:bg-[#7C3AED] border border-[#38225C] text-[#DDD6FE] hover:text-white font-bold transition-colors"
                >
                    [RIWAYAT / REFUND]
                </button>
                <button
                    type="button"
                    wire:click="openShiftModalOrDrawer"
                    class="px-2 py-0.5 bg-[#140C24] hover:bg-[#7C3AED] border border-[#38225C] text-[#DDD6FE] hover:text-white font-bold transition-colors"
                >
                    [LACI / SHIFT: {{ $activeShiftCode ?? 'CLOSED' }}]
                </button>
                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                <span class="hidden sm:inline">GATEWAY: <strong class="text-[#C06BF0]">MIDTRANS SANDBOX</strong></span>
            </div>
        </div>
    </section>


    <!-- ══════════════════════════════════════════════════════════
         RIGHT PANEL: CART ORDER SUMMARY DRAWER (35% on Desktop)
         ══════════════════════════════════════════════════════════ -->
    <aside class="w-full md:w-[380px] lg:w-[420px] bg-white flex flex-col flex-shrink-0 overflow-hidden z-10 shadow-[-4px_0_0_#0A090D]">
        
        <!-- Cart Dossier Title Bar -->
        <div class="title-bar !py-2.5 !px-3.5 flex-shrink-0">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-[#C06BF0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
                <span class="tracking-widest">ORDER LEDGER</span>
            </div>
            <span class="badge-lilac !text-[9px] !py-0.5 !px-2 font-mono">
                {{ count($cart) }} {{ count($cart) === 1 ? 'ITEM' : 'ITEMS' }} · {{ $this->totalUnits }} PCS
            </span>
        </div>

        <!-- Customer Identity Bar with Quick Edit Toggle -->
        <div class="p-2.5 bg-[#F4F1FA] border-b-2 border-[#0A090D] flex items-center justify-between text-xs font-mono">
            <div class="flex items-center gap-2 truncate">
                <span class="text-[#8C849B]">CUSTOMER:</span>
                <span class="font-bold text-[#0A090D] truncate">{{ $customerName }}</span>
                @if (strlen($orderNotes) > 0)
                    <span class="badge-dark !text-[8px] !py-0 !px-1 truncate" title="{{ $orderNotes }}">NOTE</span>
                @endif
            </div>
            <button 
                type="button" 
                wire:click="$toggle('showCustomerModal')" 
                class="text-[10px] text-[#7C3AED] hover:text-[#5B1AA0] font-bold focus:outline-none flex-shrink-0"
            >
                {{ $showCustomerModal ? '[CLOSE]' : '[EDIT]' }}
            </button>
        </div>

        <!-- Inline Customer & Table Note Editor Drawer -->
        @if ($showCustomerModal)
            <div class="p-3 bg-[#FFFFFF] border-b-2 border-[#0A090D] space-y-2 text-xs font-mono">
                <div>
                    <label class="block text-[10px] text-[#8C849B] font-bold mb-1">GUEST NAME / TABLE #:</label>
                    <input 
                        type="text" 
                        wire:model.live.debounce.300ms="customerName"
                        placeholder="e.g. Meja 04 / Mas Dimas"
                        class="input-brutal w-full !py-1.5 !px-2 text-xs"
                    >
                </div>
                <div>
                    <label class="block text-[10px] text-[#8C849B] font-bold mb-1">ORDER NOTES (OPTIONAL):</label>
                    <input 
                        type="text" 
                        wire:model.live.debounce.300ms="orderNotes"
                        placeholder="e.g. Less sugar, extra ice, takeaway"
                        class="input-brutal w-full !py-1.5 !px-2 text-xs"
                    >
                </div>
            </div>
        @endif

        <!-- Cart Line Items Area (Scrollable) -->
        <div class="flex-1 overflow-y-auto p-3 min-h-0 flex flex-col {{ empty($cart) ? 'items-center justify-center text-center' : 'space-y-2' }}">
            @if (empty($cart))
                <!-- Empty Cart Illustration State -->
                <div class="w-16 h-16 border-2 border-dashed border-[#8C849B] flex items-center justify-center mb-3 text-[#8C849B]">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div class="font-display text-base tracking-wide text-[#0A090D] uppercase">
                    Cart is Empty
                </div>
                <p class="font-mono text-[11px] text-[#8C849B] max-w-[220px] mt-1">
                    Select items from the catalog or press <strong class="text-[#0A090D]">[F2]</strong> to search.
                </p>
            @else
                <!-- Active Line Items List -->
                @foreach ($cart as $item)
                    <div class="p-2.5 bg-[#F4F1FA] border-1.5 border-[#0A090D] shadow-[2px_2px_0_#0A090D] flex flex-col gap-2">
                        <!-- Top Row: Name, SKU & Remove Button -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <h5 class="font-display text-xs text-[#0A090D] uppercase tracking-wide truncate" title="{{ $item['name'] }}">
                                    {{ $item['name'] }}
                                </h5>
                                <div class="font-mono text-[10px] text-[#7C3AED] font-bold">
                                    {{ $item['sku'] }} · Rp {{ number_format($item['price'], 0, ',', '.') }}
                                </div>
                            </div>
                            
                            <!-- Trash / Remove Item Button -->
                            <button 
                                type="button" 
                                wire:click="removeFromCart({{ $item['id'] }})"
                                class="w-5 h-5 flex items-center justify-center text-[#8C849B] hover:text-red-600 hover:bg-red-50 transition-colors focus:outline-none"
                                title="Hapus item dari keranjang"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>

                        <!-- Bottom Row: Stepper (- / +) and Line Total -->
                        <div class="flex items-center justify-between pt-1 border-t border-[#0A090D]/10">
                            <!-- Quantity Stepper Controls -->
                            <div class="flex items-center">
                                <!-- Decrement Button -->
                                <button 
                                    type="button" 
                                    wire:click="decrementQuantity({{ $item['id'] }})"
                                    class="w-6 h-6 flex items-center justify-center bg-white border border-[#0A090D] font-mono font-bold text-xs hover:bg-[#7C3AED] hover:text-white transition-colors"
                                    title="Kurang 1"
                                >
                                    @if ($item['quantity'] === 1)
                                        <svg class="w-3 h-3 text-red-600 hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    @else
                                        -
                                    @endif
                                </button>

                                <!-- Quantity Pill -->
                                <span class="font-mono font-bold text-xs px-2.5 py-0.5 bg-white border-y border-[#0A090D] min-w-[28px] text-center select-none">
                                    {{ $item['quantity'] }}
                                </span>

                                <!-- Increment Button -->
                                <button 
                                    type="button" 
                                    wire:click="incrementQuantity({{ $item['id'] }})"
                                    {{ $item['quantity'] >= $item['stock'] ? 'disabled' : '' }}
                                    class="w-6 h-6 flex items-center justify-center bg-white border border-[#0A090D] font-mono font-bold text-xs 
                                        {{ $item['quantity'] >= $item['stock'] ? 'opacity-40 cursor-not-allowed bg-gray-200' : 'hover:bg-[#7C3AED] hover:text-white' }} transition-colors"
                                    title="Tambah 1 (Max: {{ $item['stock'] }})"
                                >
                                    +
                                </button>

                                @if ($item['quantity'] >= $item['stock'])
                                    <span class="ml-2 text-[9px] font-mono font-bold text-red-600 uppercase">
                                        MAX
                                    </span>
                                @endif
                            </div>

                            <!-- Line Item Total -->
                            <div class="font-mono text-xs font-bold text-[#0A090D]">
                                Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <!-- ══════════════════════════════════════════════════════════
             FINANCIAL CALCULATION ENGINE & PRICING DOSSIER
             ══════════════════════════════════════════════════════════ -->
        <div class="bg-[#F4F1FA] border-t-2 border-[#0A090D] p-3.5 space-y-2 flex-shrink-0 font-mono text-xs select-none">
            
            <!-- Subtotal Line -->
            <div class="flex items-center justify-between text-[#4B4556]">
                <span class="font-bold">SUBTOTAL</span>
                <span class="font-bold text-[#0A090D]">Rp {{ number_format($this->subtotal, 0, ',', '.') }}</span>
            </div>

            <!-- Discount Line with Interactive Presets Toggle -->
            <div class="flex items-center justify-between text-[#4B4556]">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold">DISCOUNT</span>
                    <button 
                        type="button" 
                        wire:click="$toggle('showDiscountOptions')"
                        class="text-[9px] font-mono font-bold underline text-[#7C3AED] hover:text-[#5B1AA0]"
                    >
                        {{ $showDiscountOptions ? '[HIDE]' : ($discountValue > 0 ? '[CHANGE]' : '[+ APPLY]') }}
                    </button>
                </div>
                <div class="flex items-center gap-1.5">
                    @if ($this->discountAmount > 0)
                        <span class="font-bold text-[#7C3AED]">
                            - Rp {{ number_format($this->discountAmount, 0, ',', '.') }}
                        </span>
                        <button 
                            type="button" 
                            wire:click="clearDiscount" 
                            class="text-red-600 hover:text-red-800 text-[10px] font-bold" 
                            title="Remove discount"
                        >
                            ✕
                        </button>
                    @else
                        <span class="font-bold text-[#0A090D]">Rp 0</span>
                    @endif
                </div>
            </div>

            <!-- Expandable Quick Discount Preset Chips -->
            @if ($showDiscountOptions)
                <div class="p-2 bg-white border border-[#0A090D] shadow-[2px_2px_0_#0A090D] space-y-1.5">
                    <div class="text-[9px] font-bold text-[#8C849B]">SELECT DISCOUNT PRESET:</div>
                    <div class="flex flex-wrap gap-1">
                        <button 
                            type="button" 
                            wire:click="applyDiscount('percent', 5)"
                            class="badge-dark !text-[9px] !py-0.5 !px-1.5 hover:bg-[#7C3AED]"
                        >
                            5%
                        </button>
                        <button 
                            type="button" 
                            wire:click="applyDiscount('percent', 10)"
                            class="badge-dark !text-[9px] !py-0.5 !px-1.5 hover:bg-[#7C3AED]"
                        >
                            10%
                        </button>
                        <button 
                            type="button" 
                            wire:click="applyDiscount('percent', 20)"
                            class="badge-dark !text-[9px] !py-0.5 !px-1.5 hover:bg-[#7C3AED]"
                        >
                            20%
                        </button>
                        <button 
                            type="button" 
                            wire:click="applyDiscount('fixed', 5000)"
                            class="badge-white !text-[9px] !py-0.5 !px-1.5 hover:bg-[#F4F1FA]"
                        >
                            Rp 5K
                        </button>
                        <button 
                            type="button" 
                            wire:click="applyDiscount('fixed', 10000)"
                            class="badge-white !text-[9px] !py-0.5 !px-1.5 hover:bg-[#F4F1FA]"
                        >
                            Rp 10K
                        </button>
                        <button 
                            type="button" 
                            wire:click="applyDiscount('fixed', 25000)"
                            class="badge-white !text-[9px] !py-0.5 !px-1.5 hover:bg-[#F4F1FA]"
                        >
                            Rp 25K
                        </button>
                        <button 
                            type="button" 
                            wire:click="clearDiscount"
                            class="badge-red !text-[9px] !py-0.5 !px-1.5"
                        >
                            NONE
                        </button>
                    </div>
                </div>
            @endif

            <!-- Tax (PB1 10%) Line with One-Click Toggle -->
            <div class="flex items-center justify-between text-[#4B4556]">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold">TAX (PB1 10%)</span>
                    <button 
                        type="button" 
                        wire:click="toggleTax"
                        class="{{ $enableTax ? 'badge-lilac !bg-[#7C3AED] !text-white' : 'badge-dark !bg-gray-300 !text-gray-700' }} !text-[8px] !py-0.5 !px-1.5 cursor-pointer font-bold"
                        title="Klik untuk menyalakan/mematikan pajak 10%"
                    >
                        {{ $enableTax ? 'ON' : 'OFF' }}
                    </button>
                </div>
                <span class="font-bold text-[#0A090D]">
                    Rp {{ number_format($this->taxAmount, 0, ',', '.') }}
                </span>
            </div>

            <!-- Grand Total Due Strip (Anton Typography) -->
            <div class="pt-2 border-t-2 border-[#0A090D] flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-[#8C849B] block leading-none">TOTAL DUE</span>
                    <span class="font-mono text-[11px] text-[#7C3AED] font-bold">IDR</span>
                </div>
                <div class="font-display text-3xl text-[#0A090D] leading-none tracking-tight">
                    Rp {{ number_format($this->grandTotal, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════
             CHECKOUT & RESET ACTION BUTTON BAR
             ══════════════════════════════════════════════════════════ -->
        <div class="p-3 bg-white border-t-2 border-[#0A090D] flex items-center gap-2 flex-shrink-0">
            <!-- Checkout Action Trigger (F4 Hotkey) -->
            <button 
                type="button"
                {{ empty($cart) ? 'disabled' : '' }}
                wire:click="openCheckoutModal"
                class="btn-solid flex-1 !py-3 !text-xs {{ empty($cart) ? 'opacity-50 cursor-not-allowed' : 'hover:!bg-[#7C3AED]' }} shadow-[3px_3px_0_#0A090D]"
            >
                <span>[F4] CHECKOUT ({{ count($cart) }})</span>
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>

            <!-- Clear Cart Reset Button -->
            <button 
                type="button" 
                {{ empty($cart) ? 'disabled' : '' }}
                wire:click="clearCart"
                wire:confirm="Yakin ingin mengosongkan keranjang belanja?"
                class="btn-outline !py-3 !px-3 text-xs {{ empty($cart) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-50 hover:border-red-600' }} border-2 border-[#0A090D]"
                title="Clear Cart (ESC)"
            >
                <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>

    </aside>


    <!-- ══════════════════════════════════════════════════════════
         PHASE 3.4: NEOBRUTALIST CHECKOUT DOSSIER MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showCheckoutModal)
        <div class="fixed inset-0 z-50 bg-[#0A090D]/80 flex items-center justify-center p-4">
            <div 
                class="w-full max-w-xl bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh] animate-in fade-in duration-150"
            >
                <!-- Title Bar Strip -->
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#C06BF0]"></span>
                        <span>CHECKOUT DOSSIER // ORDER RECONCILIATION</span>
                    </div>
                    <button 
                        type="button" 
                        wire:click="closeCheckoutModal" 
                        class="text-white hover:text-[#C06BF0] text-sm font-bold font-mono focus:outline-none"
                    >
                        [ESC ✕]
                    </button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-4 sm:p-5 overflow-y-auto space-y-4">
                    
                    <!-- Order Header Telemetry Grid -->
                    <div class="p-3.5 bg-[#F4F1FA] border-1.5 border-[#0A090D] flex items-center justify-between gap-3">
                        <div>
                            <div class="font-mono text-[10px] text-[#8C849B] font-bold uppercase">CUSTOMER & TABLE:</div>
                            <div class="font-display text-base text-[#0A090D] tracking-wide">{{ $customerName }}</div>
                            @if ($orderNotes)
                                <div class="font-mono text-[10px] text-[#7C3AED]">"{{ $orderNotes }}"</div>
                            @endif
                        </div>
                        <div class="text-right">
                            <div class="font-mono text-[10px] text-[#8C849B] font-bold uppercase">TOTAL PAYABLE:</div>
                            <div class="font-display text-2xl sm:text-3xl text-[#7C3AED] leading-none">
                                Rp {{ number_format($this->grandTotal, 0, ',', '.') }}
                            </div>
                            <div class="font-mono text-[9px] text-[#4B4556] mt-0.5">
                                {{ count($cart) }} Items ({{ $this->totalUnits }} Pcs)
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method Switcher Tabs -->
                    <div>
                        <div class="font-mono text-[10px] text-[#8C849B] font-bold uppercase mb-1.5">
                            SELECT PAYMENT METHOD:
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <!-- Tab: Cash (Active) -->
                            <button 
                                type="button"
                                wire:click="$set('selectedPaymentMethod', 'cash')"
                                class="p-3 border-2 border-[#0A090D] flex items-center gap-2.5 text-left transition-all
                                    {{ $selectedPaymentMethod === 'cash' 
                                        ? 'bg-[#0A0812] text-white shadow-[3px_3px_0_#7C3AED]' 
                                        : 'bg-white text-[#0A090D] hover:bg-[#F4F1FA]' }}"
                            >
                                <div class="w-8 h-8 rounded-none bg-[#7C3AED] text-white flex items-center justify-center flex-shrink-0 font-bold font-mono text-sm">
                                    Rp
                                </div>
                                <div>
                                    <div class="font-display text-sm tracking-wide leading-tight">CASH (TUNAI)</div>
                                    <div class="font-mono text-[9px] {{ $selectedPaymentMethod === 'cash' ? 'text-[#C06BF0]' : 'text-[#8C849B]' }}">
                                        Instant Settlement
                                    </div>
                                </div>
                            </button>

                            <!-- Tab: Midtrans Snap (Prepared for Phase 3.5) -->
                            <button 
                                type="button"
                                wire:click="$set('selectedPaymentMethod', 'midtrans_snap')"
                                class="p-3 border-2 border-[#0A090D] flex items-center gap-2.5 text-left transition-all
                                    {{ $selectedPaymentMethod === 'midtrans_snap' 
                                        ? 'bg-[#0A0812] text-white shadow-[3px_3px_0_#7C3AED]' 
                                        : 'bg-white text-[#0A090D] hover:bg-[#F4F1FA]' }}"
                            >
                                <div class="w-8 h-8 rounded-none bg-[#0A090D] text-[#C06BF0] flex items-center justify-center flex-shrink-0 font-bold font-mono text-xs">
                                    QR
                                </div>
                                <div>
                                    <div class="font-display text-sm tracking-wide leading-tight flex items-center gap-1.5">
                                        MIDTRANS SNAP
                                        <span class="badge-lilac !text-[8px] !py-0 !px-1">ONLINE</span>
                                    </div>
                                    <div class="font-mono text-[9px] {{ $selectedPaymentMethod === 'midtrans_snap' ? 'text-[#C06BF0]' : 'text-[#8C849B]' }}">
                                        QRIS / VA / GoPay
                                    </div>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- CASH RECONCILIATION SECTION -->
                    @if ($selectedPaymentMethod === 'cash')
                        <div class="space-y-3 pt-1">
                            <!-- Cash Received Input -->
                            <div>
                                <label class="block font-mono text-xs text-[#0A090D] font-bold mb-1">
                                    CASH TENDERED (UANG DITERIMA):
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center font-mono font-bold text-sm text-[#8C849B]">
                                        Rp
                                    </span>
                                    <input 
                                        type="number"
                                        wire:model.live.debounce.150ms="cashTendered"
                                        class="input-brutal w-full !pl-10 !py-2.5 font-mono text-xl font-bold text-[#0A090D] border-2"
                                        placeholder="0"
                                        min="0"
                                        step="1000"
                                    >
                                </div>
                            </div>

                            <!-- Quick Preset Cash Chips -->
                            <div>
                                <div class="font-mono text-[10px] text-[#8C849B] font-bold uppercase mb-1">
                                    QUICK DENOMINATION CHIPS:
                                </div>
                                <div class="flex flex-wrap gap-1.5 font-mono">
                                    <!-- Exact Amount -->
                                    <button 
                                        type="button"
                                        wire:click="setCashTendered({{ $this->grandTotal }})"
                                        class="px-2.5 py-1 bg-[#7C3AED] hover:bg-[#5B1AA0] text-white text-xs font-bold border border-[#0A090D] shadow-[2px_2px_0_#0A090D] transition-transform active:translate-y-0.5"
                                    >
                                        UANG PAS (Rp {{ number_format($this->grandTotal, 0, ',', '.') }})
                                    </button>
                                    
                                    <!-- Standard Notes -->
                                    <button 
                                        type="button" 
                                        wire:click="setCashTendered(50000)"
                                        class="px-2.5 py-1 bg-white hover:bg-[#F4F1FA] text-[#0A090D] text-xs font-bold border border-[#0A090D] shadow-[2px_2px_0_#0A090D]"
                                    >
                                        Rp 50K
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="setCashTendered(100000)"
                                        class="px-2.5 py-1 bg-white hover:bg-[#F4F1FA] text-[#0A090D] text-xs font-bold border border-[#0A090D] shadow-[2px_2px_0_#0A090D]"
                                    >
                                        Rp 100K
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="setCashTendered(200000)"
                                        class="px-2.5 py-1 bg-white hover:bg-[#F4F1FA] text-[#0A090D] text-xs font-bold border border-[#0A090D] shadow-[2px_2px_0_#0A090D]"
                                    >
                                        Rp 200K
                                    </button>
                                    
                                    <!-- Additive Quick Chips -->
                                    <button 
                                        type="button" 
                                        wire:click="addCashTendered(10000)"
                                        class="px-2 py-1 bg-[#F4F1FA] hover:bg-white text-[#7C3AED] text-xs font-bold border border-[#0A090D] shadow-[1px_1px_0_#0A090D]"
                                    >
                                        +10K
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="addCashTendered(20000)"
                                        class="px-2 py-1 bg-[#F4F1FA] hover:bg-white text-[#7C3AED] text-xs font-bold border border-[#0A090D] shadow-[1px_1px_0_#0A090D]"
                                    >
                                        +20K
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="addCashTendered(50000)"
                                        class="px-2 py-1 bg-[#F4F1FA] hover:bg-white text-[#7C3AED] text-xs font-bold border border-[#0A090D] shadow-[1px_1px_0_#0A090D]"
                                    >
                                        +50K
                                    </button>
                                </div>
                            </div>

                            <!-- Live Change (Kembalian) Calculation Box -->
                            <div class="p-3.5 border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] 
                                {{ $this->isCashSufficient ? 'bg-[#F4F1FA]' : 'bg-[#FFF2F2]' }}"
                            >
                                @if (!$this->isCashSufficient)
                                    <div class="flex items-center justify-between text-red-600 font-mono">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full bg-red-600 animate-pulse"></span>
                                            <span class="font-bold text-xs">UANG KURANG (DEFICIT):</span>
                                        </div>
                                        <div class="font-display text-2xl text-red-600">
                                            - Rp {{ number_format($this->grandTotal - $this->cashTendered, 0, ',', '.') }}
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center justify-between font-mono">
                                        <div>
                                            <span class="text-[10px] text-[#8C849B] font-bold block uppercase">CHANGE DUE (KEMBALIAN):</span>
                                            <span class="badge-lilac !text-[9px] !py-0.5 !px-2 mt-0.5">READY TO RETURN</span>
                                        </div>
                                        <div class="font-display text-3xl sm:text-4xl text-[#0A090D] tracking-tight">
                                            Rp {{ number_format($this->changeAmount, 0, ',', '.') }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <!-- MIDTRANS SNAP INFO BOX -->
                        <div class="p-4 bg-[#F4F1FA] border-2 border-[#0A090D] space-y-3 font-mono text-xs text-[#0A090D] shadow-[3px_3px_0_#0A090D]">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 font-bold text-[#7C3AED]">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#7C3AED] animate-pulse"></span>
                                    <span>MIDTRANS SNAP GATEWAY INTEGRATION</span>
                                </div>
                                <span class="badge-lilac !text-[9px] !py-0.5 !px-2">ONLINE SETTLEMENT</span>
                            </div>
                            
                            <p class="text-[11px] text-[#4B4556] leading-relaxed">
                                Transaksi akan membuka pop-up resmi <strong class="text-[#0A090D]">Midtrans Snap</strong> yang mendukung pembayaran instan:
                            </p>

                            <!-- Channel Badges -->
                            <div class="grid grid-cols-3 gap-2 text-center pt-1">
                                <div class="p-2 bg-white border border-[#0A090D] shadow-[1.5px_1.5px_0_#0A090D]">
                                    <div class="font-display text-xs text-[#0A090D]">QRIS</div>
                                    <div class="text-[9px] text-[#8C849B]">GoPay / Dana / BCA</div>
                                </div>
                                <div class="p-2 bg-white border border-[#0A090D] shadow-[1.5px_1.5px_0_#0A090D]">
                                    <div class="font-display text-xs text-[#0A090D]">VIRTUAL ACC</div>
                                    <div class="text-[9px] text-[#8C849B]">BCA / BRI / BNI</div>
                                </div>
                                <div class="p-2 bg-white border border-[#0A090D] shadow-[1.5px_1.5px_0_#0A090D]">
                                    <div class="font-display text-xs text-[#0A090D]">E-WALLET</div>
                                    <div class="text-[9px] text-[#8C849B]">ShopeePay / etc.</div>
                                </div>
                            </div>

                            <div class="text-[10px] text-[#7C3AED] flex items-center gap-1.5 pt-1">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Status order tersinkronisasi otomatis via Webhook & polling real-time.</span>
                            </div>
                        </div>
                    @endif

                </div>

                <!-- Modal Action Footer Bar -->
                <div class="p-3 sm:p-4 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-3 flex-shrink-0">
                    <button 
                        type="button" 
                        wire:click="closeCheckoutModal"
                        class="btn-outline !py-2.5 !px-4 text-xs font-mono font-bold"
                    >
                        [ESC] BATAL
                    </button>

                    @if ($selectedPaymentMethod === 'cash')
                        <button 
                            type="button"
                            wire:click="processCashPayment"
                            {{ !$this->isCashSufficient ? 'disabled' : '' }}
                            class="btn-solid !py-2.5 !px-5 text-xs font-mono font-bold 
                                {{ !$this->isCashSufficient 
                                    ? 'opacity-40 cursor-not-allowed bg-gray-400' 
                                    : '!bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[4px_4px_0_#0A090D]' }}"
                        >
                            <span>SELESAIKAN TRANSAKSI TUNAI</span>
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>
                    @else
                        <button 
                            type="button"
                            wire:click="processMidtransPayment"
                            wire:loading.attr="disabled"
                            class="btn-solid !py-2.5 !px-5 text-xs font-mono font-bold !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[4px_4px_0_#0A090D] flex items-center gap-2"
                        >
                            <span wire:loading.remove wire:target="processMidtransPayment">
                                BAYAR VIA MIDTRANS SNAP (QRIS / VA)
                            </span>
                            <span wire:loading wire:target="processMidtransPayment" class="flex items-center gap-2">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                MEMPROSES TOKEN MIDTRANS...
                            </span>
                            <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif


    <!-- ══════════════════════════════════════════════════════════
         PHASE 3.4 / 3.6: TRANSACTION RECEIPT DOSSIER MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showReceiptModal && !empty($lastReceiptData))
        <div class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div 
                class="w-full max-w-sm bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col animate-in zoom-in-95 duration-150"
            >
                <!-- Title Bar -->
                <div class="title-bar !py-2 !px-3.5 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                        <span>RECEIPT // TRANSACTION SETTLED</span>
                    </div>
                    <button 
                        type="button" 
                        wire:click="closeReceiptModal" 
                        class="text-white hover:text-[#C06BF0] text-xs font-mono font-bold"
                    >
                        ✕
                    </button>
                </div>

                <!-- Printable Receipt Body -->
                <div id="pos-printable-receipt" class="p-5 font-mono text-xs text-[#0A090D] space-y-3 bg-white">
                    <!-- Café Header -->
                    <div class="text-center pb-3 border-b-2 border-dashed border-[#0A090D]">
                        <h3 class="font-display text-xl tracking-wider uppercase text-[#0A090D]">
                            ZEROTSU CAFÉ
                        </h3>
                        <p class="text-[10px] text-[#8C849B] mt-0.5">
                            Specialty Coffee & Neobrutalist Eatery
                        </p>
                        <div class="text-[9px] text-[#4B4556] mt-1">
                            Jl. Studio Zero No. 01 · Jakarta
                        </div>
                    </div>

                    <!-- Receipt Metadata -->
                    <div class="space-y-0.5 text-[10px] pb-2 border-b border-[#0A090D]/20">
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">ORDER #:</span>
                            <span class="font-bold text-[#0A090D]">{{ $lastReceiptData['order_number'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">DATE:</span>
                            <span>{{ $lastReceiptData['created_at'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">CASHIER:</span>
                            <span>{{ $lastReceiptData['cashier_name'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">CUSTOMER:</span>
                            <span class="font-bold">{{ $lastReceiptData['customer_name'] }}</span>
                        </div>
                    </div>

                    <!-- Itemized List -->
                    <div class="space-y-1.5 py-1 text-[11px] border-b border-[#0A090D]/20">
                        @foreach ($lastReceiptData['items'] as $it)
                            <div>
                                <div class="font-bold uppercase truncate">{{ $it['name'] }}</div>
                                <div class="flex justify-between text-[10px] text-[#4B4556]">
                                    <span>{{ $it['quantity'] }} x Rp {{ number_format($it['price'], 0, ',', '.') }}</span>
                                    <span class="font-bold text-[#0A090D]">
                                        Rp {{ number_format($it['price'] * $it['quantity'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pricing Breakdown -->
                    <div class="space-y-1 text-xs pt-1 border-b-2 border-dashed border-[#0A090D] pb-3">
                        <div class="flex justify-between text-[#4B4556]">
                            <span>SUBTOTAL:</span>
                            <span>Rp {{ number_format($lastReceiptData['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        @if ($lastReceiptData['discount_amount'] > 0)
                            <div class="flex justify-between text-[#7C3AED]">
                                <span>DISCOUNT:</span>
                                <span>- Rp {{ number_format($lastReceiptData['discount_amount'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ($lastReceiptData['tax_amount'] > 0)
                            <div class="flex justify-between text-[#4B4556]">
                                <span>TAX (PB1 10%):</span>
                                <span>Rp {{ number_format($lastReceiptData['tax_amount'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between font-bold text-sm text-[#0A090D] pt-1 border-t border-[#0A090D]/20">
                            <span>TOTAL DUE:</span>
                            <span class="font-display text-lg">Rp {{ number_format($lastReceiptData['total_amount'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Payment & Change Due Strip -->
                    <div class="space-y-1 text-xs pt-1">
                        <div class="flex justify-between text-[#4B4556]">
                            <span>METHOD:</span>
                            <span class="font-bold uppercase">{{ $lastReceiptData['payment_method'] }}</span>
                        </div>
                        <div class="flex justify-between text-[#4B4556]">
                            <span>CASH TENDERED:</span>
                            <span class="font-bold text-[#0A090D]">Rp {{ number_format($lastReceiptData['cash_tendered'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm font-bold bg-[#F4F1FA] p-2 border border-[#0A090D]">
                            <span class="text-[#7C3AED]">KEMBALIAN:</span>
                            <span class="font-display text-lg text-[#0A090D]">
                                Rp {{ number_format($lastReceiptData['change_amount'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Thank You Footer Note -->
                    <div class="text-center pt-2 text-[9px] text-[#8C849B]">
                        TERIMA KASIH ATAS KUNJUNGAN ANDA!<br>
                        POWERED BY ZEROTSUPOS
                    </div>
                </div>

                <!-- Receipt Modal Actions -->
                <div class="p-3 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-2 flex-shrink-0">
                    <button 
                        type="button" 
                        onclick="window.print()"
                        class="btn-outline !py-2 !px-3 text-xs font-mono font-bold flex items-center gap-1.5"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="square" stroke-linejoin="miter" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        <span>PRINT</span>
                    </button>

                    <button 
                        type="button" 
                        wire:click="closeReceiptModal"
                        class="btn-solid !py-2 !px-4 text-xs font-mono font-bold !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[2px_2px_0_#0A090D]"
                    >
                        <span>TRANSAKSI BARU</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 3.5 / 3.6: MIDTRANS SNAP WAITING & POLLING MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showSnapWaitingModal)
        <div 
            wire:key="modal-snap-waiting"
            wire:poll.2000ms="checkPendingPaymentStatus"
            class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4"
        >
            <div class="w-full max-w-md bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col">
                <!-- Title Bar Strip -->
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#7C3AED] animate-ping"></span>
                        <span>MIDTRANS ONLINE // MENUNGGU PEMBAYARAN</span>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="p-6 text-center space-y-4">
                    <!-- Pulsing QR / Scanner Animation -->
                    <div class="relative w-28 h-28 mx-auto bg-[#F4F1FA] border-2 border-[#0A090D] shadow-[4px_4px_0_#0A090D] flex items-center justify-center overflow-hidden">
                        <div class="absolute inset-x-0 h-1 bg-[#7C3AED] shadow-[0_0_8px_#7C3AED] animate-bounce"></div>
                        <svg class="w-16 h-16 text-[#0A090D]" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M3 3h6v6H3V3zm2 2v2h2V5H5zm8-2h6v6h-6V3zm2 2v2h2V5h-2zM3 13h6v6H3v-6zm2 2v2h2v-2H5zm13-2h3v2h-3v-2zm-5 0h2v3h-2v-3zm2 3h2v3h-2v-3zm2 2h3v2h-3v-2zm-4 1h2v2h-2v-2zm-3-3h2v2h-2v-2zm0-3h2v2h-2v-2zm6-2h2v2h-2v-2z"/>
                        </svg>
                    </div>

                    <!-- Telemetry & Status -->
                    <div>
                        <div class="font-mono text-xs text-[#8C849B] font-bold uppercase tracking-wider">
                            ORDER NOMOR:
                        </div>
                        <div class="font-display text-xl text-[#0A090D] tracking-wide mt-0.5">
                            {{ $pendingOrderNumber }}
                        </div>
                        <div class="font-display text-3xl text-[#7C3AED] mt-1">
                            Rp {{ number_format($this->grandTotal, 0, ',', '.') }}
                        </div>
                    </div>

                    <!-- Status Indicator Banner -->
                    <div class="p-3 bg-[#F4F1FA] border border-[#0A090D] font-mono text-xs text-[#4B4556] flex items-center justify-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                        <span>Menunggu webhook settlement (Polling 2s)...</span>
                    </div>

                    @if (config('app.debug'))
                        <!-- Quick Sandbox Helper -->
                        <div class="p-2.5 bg-yellow-50 border border-yellow-400 font-mono text-[11px] text-yellow-900 space-y-1.5 text-left">
                            <div class="font-bold flex items-center gap-1 text-yellow-800">
                                <span>⚡ DEV SANDBOX SHORTCUT:</span>
                            </div>
                            <p class="text-[10px]">
                                Ingin menguji instan tanpa scan QR fisik di Midtrans?
                            </p>
                            <div class="flex gap-2 pt-1">
                                <button 
                                    type="button"
                                    wire:click="simulateSnapSettlement"
                                    class="px-2.5 py-1 bg-[#7C3AED] text-white font-bold text-[10px] border border-[#0A090D] shadow-[1px_1px_0_#0A090D] hover:bg-[#5B1AA0]"
                                >
                                    Simulasikan Sukses (QRIS)
                                </button>
                                <button 
                                    type="button"
                                    wire:click="showSnapSimulator"
                                    class="px-2.5 py-1 bg-white text-[#0A090D] font-bold text-[10px] border border-[#0A090D] shadow-[1px_1px_0_#0A090D] hover:bg-[#F4F1FA]"
                                >
                                    Buka Simulator
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Footer Action Bar -->
                <div class="p-3 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between">
                    <button 
                        type="button" 
                        wire:click="cancelPendingOrder"
                        class="btn-outline !py-2 !px-4 text-xs font-mono font-bold w-full"
                    >
                        [ESC] BATALKAN PESANAN & KEMBALI KE KASIR
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 3.5: MIDTRANS SNAP SANDBOX SIMULATOR MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showSnapSimulatorModal)
        <div wire:key="modal-snap-simulator" class="fixed inset-0 z-[60] bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-lg bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col">
                <!-- Dark Title Bar Strip -->
                <div class="title-bar-dark !py-2.5 !px-4 flex-shrink-0 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#C06BF0]"></span>
                        <span class="font-display tracking-wider text-sm">MIDTRANS SANDBOX SIMULATOR // LOCAL DEV</span>
                    </div>
                    <span class="badge-lilac !text-[8px] !py-0.5 !px-2">OFFLINE TEST HARNESS</span>
                </div>

                <!-- Simulator Body -->
                <div class="p-5 font-mono text-xs text-[#0A090D] space-y-4">
                    <div class="p-3 bg-[#F4F1FA] border-1.5 border-[#0A090D] space-y-1">
                        <div class="flex justify-between text-[11px]">
                            <span class="text-[#8C849B] font-bold">ORDER NUMBER:</span>
                            <span class="font-bold text-[#0A090D]">{{ $pendingOrderNumber }}</span>
                        </div>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-[#8C849B] font-bold">TOTAL AMOUNT:</span>
                            <span class="font-display text-base text-[#7C3AED]">
                                Rp {{ number_format($this->grandTotal, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between text-[10px] pt-1 border-t border-[#0A090D]/10">
                            <span class="text-[#8C849B]">MOCK SNAP TOKEN:</span>
                            <span class="font-mono text-[9px] text-[#4B4556] truncate max-w-[200px]" title="{{ $pendingSnapToken }}">
                                {{ $pendingSnapToken ?: 'NONE' }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="text-[11px] font-bold text-[#0A090D]">SIMULASIKAN RESPON MIDTRANS CLIENT:</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <!-- Button: QRIS Settlement -->
                            <button 
                                type="button"
                                wire:click="simulateSnapSettlement"
                                class="p-3 bg-[#7C3AED] hover:bg-[#5B1AA0] text-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] text-left transition-transform active:translate-y-0.5"
                            >
                                <div class="font-display text-sm">QRIS SETTLEMENT</div>
                                <div class="text-[9px] text-[#DDD6FE] mt-0.5">Simulasikan scan QR & pelunasan instan</div>
                            </button>

                            <!-- Button: Virtual Account Settlement -->
                            <button 
                                type="button"
                                wire:click="simulateWebhookNotification('settlement')"
                                class="p-3 bg-[#0A0812] hover:bg-[#140C24] text-white border-2 border-[#0A090D] shadow-[3px_3px_0_#7C3AED] text-left transition-transform active:translate-y-0.5"
                            >
                                <div class="font-display text-sm text-[#C06BF0]">BCA / BRI VA SETTLE</div>
                                <div class="text-[9px] text-[#DDD6FE] mt-0.5">Simulasikan transfer VA via webhook</div>
                            </button>

                            <!-- Button: Expired -->
                            <button 
                                type="button"
                                wire:click="simulateWebhookNotification('expire')"
                                class="p-2.5 bg-white hover:bg-gray-100 text-[#0A090D] border-2 border-[#0A090D] shadow-[2px_2px_0_#0A090D] text-left"
                            >
                                <div class="font-display text-xs text-amber-700">EXPIRED BILL</div>
                                <div class="text-[9px] text-[#8C849B]">Batas waktu bayar habis</div>
                            </button>

                            <!-- Button: Cancelled -->
                            <button 
                                type="button"
                                wire:click="simulateWebhookNotification('cancel')"
                                class="p-2.5 bg-white hover:bg-red-50 text-red-600 border-2 border-[#0A090D] shadow-[2px_2px_0_#0A090D] text-left"
                            >
                                <div class="font-display text-xs text-red-700">CANCELLED TRANSACTION</div>
                                <div class="text-[9px] text-[#8C849B]">Pembayaran dibatalkan pelanggan</div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="p-3 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between">
                    <button 
                        type="button" 
                        wire:click="cancelPendingOrder"
                        class="btn-outline !py-2 !px-4 text-xs font-mono font-bold"
                    >
                        BATALKAN TRANSAKSI
                    </button>
                    <button 
                        type="button" 
                        wire:click="$set('showSnapSimulatorModal', false)"
                        class="btn-solid !py-2 !px-4 text-xs font-mono font-bold"
                    >
                        TUTUP SIMULATOR
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 5.3: OPEN SHIFT MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showOpenShiftModal)
        <div class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-md bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#F59E0B] animate-pulse"></span>
                        <span>CASHIER SHIFT // OPEN REGISTER</span>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showOpenShiftModal', false)"
                        class="text-white hover:text-[#C06BF0] text-sm font-bold font-mono focus:outline-none"
                    >
                        [ESC ✕]
                    </button>
                </div>

                <div class="p-5 font-mono text-xs text-[#0A090D] space-y-4">
                    <div class="p-3 bg-[#F4F1FA] border-1.5 border-[#0A090D] flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-[#8C849B] font-bold">TERMINAL</div>
                            <div class="font-display text-base text-[#0A090D]">{{ $terminalId }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] text-[#8C849B] font-bold">OPERATOR</div>
                            <div class="font-bold text-[#7C3AED]">{{ auth()->user()->name ?? 'Zerotsu Cashier' }}</div>
                        </div>
                    </div>

                    @if ($shiftModalError)
                        <div class="p-2.5 bg-[#FFF2F2] border-2 border-[#0A090D] text-red-700 text-[11px] font-bold">
                            ALERT: {{ $shiftModalError }}
                        </div>
                    @endif

                    <div>
                        <label class="block text-[11px] font-bold text-[#0A090D] mb-1">
                            MODAL AWAL LACI (OPENING CASH):
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center font-bold text-sm text-[#8C849B]">
                                Rp
                            </span>
                            <input
                                type="number"
                                wire:model.live="openingCashInput"
                                min="0"
                                step="10000"
                                class="input-brutal w-full !pl-10 !py-2.5 font-mono text-xl font-bold text-[#0A090D] border-2"
                            >
                        </div>
                    </div>

                    <div>
                        <div class="text-[10px] text-[#8C849B] font-bold uppercase mb-1.5">
                            PRESET MODAL CEPAT:
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ([0 => 'Rp 0', 200000 => 'Rp 200K', 300000 => 'Rp 300K', 500000 => 'Rp 500K', 1000000 => 'Rp 1 Juta'] as $preset => $label)
                                <button
                                    type="button"
                                    wire:click="setOpeningCash({{ $preset }})"
                                    class="px-2.5 py-1 text-xs font-bold border border-[#0A090D] shadow-[2px_2px_0_#0A090D] {{ $openingCashInput === $preset ? 'bg-[#7C3AED] text-white' : 'bg-white hover:bg-[#F4F1FA] text-[#0A090D]' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-[#8C849B] mb-1">
                            CATATAN PEMBUKAAN (OPSIONAL):
                        </label>
                        <input
                            type="text"
                            wire:model="openingNotesInput"
                            placeholder="e.g. Shift pagi, pecahan receh lengkap"
                            class="input-brutal w-full !py-2 text-xs"
                        >
                    </div>
                </div>

                <div class="p-3.5 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-2">
                    <button
                        type="button"
                        wire:click="$set('showOpenShiftModal', false)"
                        class="btn-outline !py-2 !px-3.5 text-xs font-mono font-bold"
                    >
                        NANTI
                    </button>
                    <button
                        type="button"
                        wire:click="openShift"
                        class="btn-solid !py-2.5 !px-4 text-xs font-mono font-bold !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[3px_3px_0_#0A090D]"
                    >
                        BUKA SHIFT &amp; MULAI KASIR
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 5.3: CASH DRAWER & CASH IN/OUT MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showShiftDrawerModal && $this->activeShiftSummary)
        @php($summary = $this->activeShiftSummary)
        <div class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-2xl bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh]">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                        <span>CASH DRAWER // {{ $summary['shift_code'] }}</span>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showShiftDrawerModal', false)"
                        class="text-white hover:text-[#C06BF0] text-sm font-bold font-mono focus:outline-none"
                    >
                        [ESC ✕]
                    </button>
                </div>

                <div class="p-4 sm:p-5 overflow-y-auto space-y-4 font-mono text-xs text-[#0A090D]">
                    <!-- Live Shift Telemetry Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <div class="p-2.5 bg-[#F4F1FA] border border-[#0A090D]">
                            <div class="text-[9px] text-[#8C849B] font-bold">MODAL AWAL</div>
                            <div class="font-display text-base text-[#0A090D]">Rp {{ number_format($summary['opening_cash'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-2.5 bg-[#F4F1FA] border border-[#0A090D]">
                            <div class="text-[9px] text-[#8C849B] font-bold">PENJUALAN TUNAI ({{ $summary['cash_sales_count'] }})</div>
                            <div class="font-display text-base text-[#10B981]">+ Rp {{ number_format($summary['cash_sales_total'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-2.5 bg-[#F4F1FA] border border-[#0A090D]">
                            <div class="text-[9px] text-[#8C849B] font-bold">MIDTRANS ({{ $summary['midtrans_sales_count'] }})</div>
                            <div class="font-display text-base text-[#7C3AED]">Rp {{ number_format($summary['midtrans_sales_total'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-2.5 bg-white border border-[#0A090D]">
                            <div class="text-[9px] text-[#8C849B] font-bold">KAS MASUK (IN)</div>
                            <div class="font-bold text-sm text-[#10B981]">+ Rp {{ number_format($summary['cash_in_total'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-2.5 bg-white border border-[#0A090D]">
                            <div class="text-[9px] text-[#8C849B] font-bold">KAS KELUAR (OUT)</div>
                            <div class="font-bold text-sm text-red-600">- Rp {{ number_format($summary['cash_out_total'], 0, ',', '.') }}</div>
                        </div>
                        <div class="p-2.5 bg-[#0A0812] text-white border-2 border-[#0A090D] shadow-[3px_3px_0_#7C3AED]">
                            <div class="text-[9px] text-[#C06BF0] font-bold">EXPECTED CASH LACI</div>
                            <div class="font-display text-lg text-white">Rp {{ number_format($summary['expected_cash'], 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <!-- Cash In / Cash Out Form -->
                    <div class="p-3.5 bg-[#F4F1FA] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs uppercase">CATAT KAS MASUK / KELUAR (PETTY CASH)</span>
                            <div class="flex gap-1.5">
                                <button
                                    type="button"
                                    wire:click="$set('cashMovementType', 'cash_in')"
                                    class="px-2.5 py-1 text-[10px] font-bold border border-[#0A090D] {{ $cashMovementType === 'cash_in' ? 'bg-[#10B981] text-[#0A090D] shadow-[2px_2px_0_#0A090D]' : 'bg-white text-[#0A090D]' }}"
                                >
                                    + KAS MASUK
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('cashMovementType', 'cash_out')"
                                    class="px-2.5 py-1 text-[10px] font-bold border border-[#0A090D] {{ $cashMovementType === 'cash_out' ? 'bg-[#FF5C5C] text-[#0A090D] shadow-[2px_2px_0_#0A090D]' : 'bg-white text-[#0A090D]' }}"
                                >
                                    - KAS KELUAR
                                </button>
                            </div>
                        </div>

                        @if ($shiftModalError)
                            <div class="p-2 bg-[#FFF2F2] border border-[#0A090D] text-red-700 text-[11px] font-bold">
                                ALERT: {{ $shiftModalError }}
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] text-[#8C849B] font-bold mb-1">NOMINAL (IDR):</label>
                                <input
                                    type="number"
                                    wire:model="cashMovementAmount"
                                    min="1000"
                                    step="1000"
                                    placeholder="e.g. 25000"
                                    class="input-brutal w-full !py-2 text-xs font-bold"
                                >
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @foreach ([10000 => '10K', 20000 => '20K', 50000 => '50K', 100000 => '100K'] as $amt => $lbl)
                                        <button
                                            type="button"
                                            wire:click="setCashMovementAmount({{ $amt }})"
                                            class="px-2 py-0.5 bg-white hover:bg-[#DDD6FE] border border-[#0A090D] text-[10px] font-bold"
                                        >
                                            {{ $lbl }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] text-[#8C849B] font-bold mb-1">KETERANGAN / ALASAN:</label>
                                <input
                                    type="text"
                                    wire:model="cashMovementNote"
                                    placeholder="{{ $cashMovementType === 'cash_out' ? 'e.g. Beli es batu / galon' : 'e.g. Tambah uang kembalian' }}"
                                    class="input-brutal w-full !py-2 text-xs"
                                >
                                <button
                                    type="button"
                                    wire:click="recordCashMovement"
                                    class="mt-1.5 w-full btn-solid !py-2 text-[11px] !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[2px_2px_0_#0A090D]"
                                >
                                    CATAT {{ $cashMovementType === 'cash_out' ? 'KAS KELUAR' : 'KAS MASUK' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Movements Ledger -->
                    <div>
                        <div class="text-[10px] text-[#8C849B] font-bold uppercase mb-1.5">
                            RIWAYAT MUTASI LACI TERBARU:
                        </div>
                        <div class="border border-[#0A090D] divide-y divide-[#0A090D]/15 max-h-44 overflow-y-auto bg-white">
                            @forelse ($this->activeShiftMovements as $mv)
                                <div class="p-2 flex items-center justify-between gap-2 text-[11px]">
                                    <div class="min-w-0">
                                        <span class="px-1.5 py-0.5 text-[9px] font-bold border border-[#0A090D] mr-1.5 {{ $mv->amount >= 0 ? 'bg-[#D1FAE5] text-[#065F46]' : 'bg-[#FEE2E2] text-[#991B1B]' }}">
                                            {{ strtoupper($mv->type->value) }}
                                        </span>
                                        <span class="font-bold text-[#0A090D] truncate">{{ $mv->note }}</span>
                                        <div class="text-[9px] text-[#8C849B] mt-0.5">
                                            {{ $mv->created_at->format('H:i') }} · Saldo akhir: Rp {{ number_format($mv->balance_after, 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <div class="font-bold flex-shrink-0 {{ $mv->amount >= 0 ? 'text-[#10B981]' : 'text-red-600' }}">
                                        {{ $mv->amount >= 0 ? '+' : '-' }} Rp {{ number_format(abs($mv->amount), 0, ',', '.') }}
                                    </div>
                                </div>
                            @empty
                                <div class="p-3 text-center text-[#8C849B] text-[11px]">
                                    Belum ada mutasi kas pada shift ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-2 flex-shrink-0">
                    <span class="text-[10px] text-[#8C849B] font-mono">
                        Dibuka: {{ $summary['opened_at']?->format('d M Y H:i') }} WIB
                    </span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="$set('showShiftDrawerModal', false)"
                            class="btn-outline !py-2 !px-3.5 text-xs font-mono font-bold"
                        >
                            [ESC] TUTUP
                        </button>
                        <button
                            type="button"
                            wire:click="openCloseShiftModal"
                            class="btn-solid !py-2 !px-3.5 text-xs font-mono font-bold !bg-[#0A0812] hover:!bg-[#7C3AED] text-white shadow-[2px_2px_0_#7C3AED]"
                        >
                            TUTUP SHIFT &amp; REKONSILIASI
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 5.4: CLOSE SHIFT & CASH RECONCILIATION MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showCloseShiftModal && $this->activeShiftSummary)
        @php($closeSummary = $this->activeShiftSummary)
        @php($diff = $this->closingDiscrepancy)
        <div class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-lg bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh]">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#C06BF0]"></span>
                        <span>CLOSE SHIFT // {{ $closeSummary['shift_code'] }}</span>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showCloseShiftModal', false)"
                        class="text-white hover:text-[#C06BF0] text-sm font-bold font-mono focus:outline-none"
                    >
                        [ESC ✕]
                    </button>
                </div>

                <div class="p-4 sm:p-5 overflow-y-auto space-y-4 font-mono text-xs text-[#0A090D]">
                    @if ($closeSummary['pending_orders_count'] > 0)
                        <div class="p-2.5 bg-[#FEF3C7] border-2 border-[#0A090D] text-[#92400E] text-[11px] font-bold">
                            PERHATIAN: Masih ada {{ $closeSummary['pending_orders_count'] }} order berstatus PENDING PAYMENT pada shift ini.
                        </div>
                    @endif

                    @if ($shiftModalError)
                        <div class="p-2.5 bg-[#FFF2F2] border-2 border-[#0A090D] text-red-700 text-[11px] font-bold">
                            ALERT: {{ $shiftModalError }}
                        </div>
                    @endif

                    <div class="p-3.5 bg-[#F4F1FA] border-1.5 border-[#0A090D] space-y-1.5">
                        <div class="flex justify-between text-[11px]">
                            <span class="text-[#8C849B]">TOTAL PENJUALAN ({{ $closeSummary['total_paid_orders'] }} ORDER):</span>
                            <span class="font-bold">Rp {{ number_format($closeSummary['gross_sales_total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-[#8C849B]">KAS MASUK / KELUAR:</span>
                            <span class="font-bold">
                                +{{ number_format($closeSummary['cash_in_total'], 0, ',', '.') }} / -{{ number_format($closeSummary['cash_out_total'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pt-1.5 border-t border-[#0A090D]/20">
                            <span class="font-bold text-[#7C3AED]">EXPECTED CASH (SISTEM):</span>
                            <span class="font-display text-xl text-[#0A090D]">
                                Rp {{ number_format($closeSummary['expected_cash'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[11px] font-bold text-[#0A090D]">
                                HITUNG UANG FISIK DI LACI (ACTUAL CASH):
                            </label>
                            <button
                                type="button"
                                wire:click="setActualCash({{ $closeSummary['expected_cash'] }})"
                                class="text-[10px] font-bold text-[#7C3AED] hover:text-[#5B1AA0] underline"
                            >
                                [SAMAKAN EXPECTED]
                            </button>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center font-bold text-sm text-[#8C849B]">
                                Rp
                            </span>
                            <input
                                type="number"
                                wire:model.live.debounce.150ms="actualCashInput"
                                min="0"
                                step="1000"
                                class="input-brutal w-full !pl-10 !py-2.5 font-mono text-xl font-bold text-[#0A090D] border-2"
                            >
                        </div>
                    </div>

                    <!-- Discrepancy Preview -->
                    <div class="p-3.5 border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] {{ $diff === 0 ? 'bg-[#ECFDF5]' : ($diff > 0 ? 'bg-[#F4F1FA]' : 'bg-[#FFF2F2]') }}">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-[10px] font-bold uppercase text-[#8C849B]">SELISIH KAS (ACTUAL - EXPECTED):</div>
                                <span class="badge-lilac !text-[9px] !py-0.5 !px-2 mt-1 {{ $diff === 0 ? '!bg-[#4EE085]' : ($diff < 0 ? '!bg-[#FF5C5C]' : '') }}">
                                    {{ $diff === 0 ? 'PAS / MATCH' : ($diff > 0 ? 'SURPLUS (LEBIH)' : 'SHORTAGE (KURANG)') }}
                                </span>
                            </div>
                            <div class="font-display text-2xl {{ $diff < 0 ? 'text-red-600' : 'text-[#0A090D]' }}">
                                {{ $diff > 0 ? '+' : ($diff < 0 ? '-' : '') }} Rp {{ number_format(abs($diff), 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-[#8C849B] mb-1">
                            CATATAN PENUTUPAN SHIFT (OPSIONAL):
                        </label>
                        <input
                            type="text"
                            wire:model="closingNotesInput"
                            placeholder="e.g. Laci kas cocok, siap serah terima"
                            class="input-brutal w-full !py-2 text-xs"
                        >
                    </div>
                </div>

                <div class="p-3.5 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-2 flex-shrink-0">
                    <button
                        type="button"
                        wire:click="openShiftModalOrDrawer"
                        class="btn-outline !py-2 !px-3.5 text-xs font-mono font-bold"
                    >
                        KEMBALI
                    </button>
                    <button
                        type="button"
                        wire:click="closeShift"
                        class="btn-solid !py-2.5 !px-4 text-xs font-mono font-bold !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[3px_3px_0_#0A090D]"
                    >
                        TUTUP SHIFT &amp; CETAK Z-REPORT
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 5.4: END-OF-SHIFT Z-REPORT MODAL (PRINTABLE)
         ══════════════════════════════════════════════════════════ -->
    @if ($showShiftReportModal && !empty($closedShiftReportData))
        <div class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh]">
                <div class="title-bar !py-2 !px-3.5 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                        <span>Z-REPORT // SHIFT CLOSED</span>
                    </div>
                    <button
                        type="button"
                        wire:click="closeShiftReportModal"
                        class="text-white hover:text-[#C06BF0] text-xs font-mono font-bold"
                    >
                        ✕
                    </button>
                </div>

                <div id="pos-printable-zreport" class="p-5 overflow-y-auto font-mono text-xs text-[#0A090D] space-y-3 bg-white">
                    <div class="text-center pb-2.5 border-b-2 border-dashed border-[#0A090D]">
                        <h3 class="font-display text-xl tracking-wider uppercase">ZEROTSU CAFÉ</h3>
                        <div class="text-[10px] font-bold text-[#7C3AED]">END-OF-SHIFT Z-REPORT</div>
                    </div>

                    <div class="space-y-0.5 text-[10px] pb-2 border-b border-[#0A090D]/20">
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">SHIFT:</span>
                            <span class="font-bold">{{ $closedShiftReportData['shift_code'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">TERMINAL:</span>
                            <span>{{ $closedShiftReportData['terminal_id'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">OPERATOR:</span>
                            <span class="font-bold">{{ $closedShiftReportData['cashier_name'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">OPENED:</span>
                            <span>{{ $closedShiftReportData['opened_at_label'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#8C849B]">CLOSED:</span>
                            <span>{{ $closedShiftReportData['closed_at_label'] }}</span>
                        </div>
                    </div>

                    <div class="space-y-1 text-[11px] pb-2 border-b border-[#0A090D]/20">
                        <div class="font-bold text-[10px] text-[#7C3AED]">SALES BREAKDOWN</div>
                        <div class="flex justify-between">
                            <span>CASH ({{ $closedShiftReportData['cash_sales_count'] }}):</span>
                            <span class="font-bold">Rp {{ number_format($closedShiftReportData['cash_sales_total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>MIDTRANS ({{ $closedShiftReportData['midtrans_sales_count'] }}):</span>
                            <span class="font-bold">Rp {{ number_format($closedShiftReportData['midtrans_sales_total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-bold pt-1 border-t border-[#0A090D]/15">
                            <span>GROSS SALES ({{ $closedShiftReportData['total_paid_orders'] }}):</span>
                            <span>Rp {{ number_format($closedShiftReportData['gross_sales_total'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="space-y-1 text-[11px] pb-2 border-b-2 border-dashed border-[#0A090D]">
                        <div class="font-bold text-[10px] text-[#7C3AED]">DRAWER RECONCILIATION</div>
                        <div class="flex justify-between">
                            <span>OPENING CASH:</span>
                            <span>Rp {{ number_format($closedShiftReportData['opening_cash'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>+ CASH SALES:</span>
                            <span>Rp {{ number_format($closedShiftReportData['cash_sales_total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>+ CASH IN:</span>
                            <span>Rp {{ number_format($closedShiftReportData['cash_in_total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>- CASH OUT:</span>
                            <span>Rp {{ number_format($closedShiftReportData['cash_out_total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-bold pt-1 border-t border-[#0A090D]/15">
                            <span>EXPECTED CASH:</span>
                            <span>Rp {{ number_format($closedShiftReportData['expected_cash'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-bold">
                            <span>ACTUAL CASH:</span>
                            <span>Rp {{ number_format($closedShiftReportData['actual_cash'], 0, ',', '.') }}</span>
                        </div>
                        @php($repDiff = (int) $closedShiftReportData['difference'])
                        <div class="flex justify-between font-bold p-1.5 bg-[#F4F1FA] border border-[#0A090D] mt-1">
                            <span>SELISIH:</span>
                            <span class="{{ $repDiff < 0 ? 'text-red-600' : 'text-[#0A090D]' }}">
                                {{ $repDiff > 0 ? '+' : ($repDiff < 0 ? '-' : '') }}Rp {{ number_format(abs($repDiff), 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    @if (!empty($closedShiftReportData['closing_notes']))
                        <div class="text-[10px] text-[#4B4556]">
                            NOTE: {{ $closedShiftReportData['closing_notes'] }}
                        </div>
                    @endif

                    <div class="text-center text-[9px] text-[#8C849B] pt-1">
                        ZEROTSUPOS // SHIFT ARCHIVE VERIFIED
                    </div>
                </div>

                <div class="p-3 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-2 flex-shrink-0">
                    <button
                        type="button"
                        onclick="window.print()"
                        class="btn-outline !py-2 !px-3 text-xs font-mono font-bold"
                    >
                        PRINT Z-REPORT
                    </button>
                    <button
                        type="button"
                        wire:click="closeShiftReportModal"
                        class="btn-solid !py-2 !px-4 text-xs font-mono font-bold !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[2px_2px_0_#0A090D]"
                    >
                        SELESAI
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 6: ORDER HISTORY & REFUND DOSSIER MODAL
         ══════════════════════════════════════════════════════════ -->
    @if ($showOrderHistoryModal)
        <div wire:key="modal-order-history" class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-3xl bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh]">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#C06BF0]"></span>
                        <span>ORDER HISTORY &amp; REFUND // LEDGER</span>
                    </div>
                    <button
                        type="button"
                        wire:click="closeOrderHistoryModal"
                        class="text-white hover:text-[#C06BF0] text-sm font-bold font-mono focus:outline-none"
                    >
                        [ESC ✕]
                    </button>
                </div>

                @if ($this->selectedRefundOrder)
                    @php($refundOrder = $this->selectedRefundOrder)
                    <div class="p-4 sm:p-5 overflow-y-auto space-y-4 font-mono text-xs text-[#0A090D]">
                        <div class="flex items-center justify-between gap-2">
                            <button
                                type="button"
                                wire:click="clearSelectedRefundOrder"
                                class="btn-outline !py-1.5 !px-3 text-[11px] font-bold"
                            >
                                ← KEMBALI KE DAFTAR
                            </button>
                            <span class="badge-lilac !text-[9px] !py-0.5 !px-2">
                                SISA REFUNDABLE: Rp {{ number_format($refundOrder->refundableAmount(), 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="p-3 bg-[#F4F1FA] border-1.5 border-[#0A090D] flex items-center justify-between gap-3">
                            <div>
                                <div class="font-display text-base text-[#0A090D]">{{ $refundOrder->order_number }}</div>
                                <div class="text-[10px] text-[#8C849B]">
                                    {{ $refundOrder->customer_name }} · {{ $refundOrder->created_at->format('d M Y H:i') }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[10px] text-[#8C849B]">TOTAL ORDER</div>
                                <div class="font-display text-lg text-[#7C3AED]">
                                    Rp {{ number_format($refundOrder->total_amount, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        @if ($refundModalError)
                            <div class="p-2.5 bg-[#FFF2F2] border-2 border-[#0A090D] text-red-700 text-[11px] font-bold">
                                ALERT: {{ $refundModalError }}
                            </div>
                        @endif

                        <!-- Itemized Refund Qty Selector -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold text-[#8C849B] uppercase">PILIH ITEM YANG DI-REFUND:</span>
                                <button
                                    type="button"
                                    wire:click="selectAllRefundItems"
                                    class="text-[10px] font-bold text-[#7C3AED] hover:text-[#5B1AA0] underline"
                                >
                                    [PILIH SEMUA SISA ITEM]
                                </button>
                            </div>
                            <div class="border border-[#0A090D] divide-y divide-[#0A090D]/15 bg-white">
                                @foreach ($refundOrder->items as $item)
                                    @php($maxQty = $item->refundableQuantity())
                                    @php($selectedQty = (int) ($refundQuantities[$item->id] ?? 0))
                                    <div class="p-2.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-bold text-[#0A090D] truncate">{{ $item->product_name }}</div>
                                            <div class="text-[10px] text-[#8C849B]">
                                                Rp {{ number_format($item->unit_price, 0, ',', '.') }} · Dibeli: {{ $item->quantity }} · Sisa refundable: {{ $maxQty }}
                                            </div>
                                        </div>
                                        @if ($maxQty > 0)
                                            <div class="flex items-center">
                                                <button
                                                    type="button"
                                                    wire:click="decrementRefundQty({{ $item->id }})"
                                                    class="w-6 h-6 bg-white border border-[#0A090D] font-bold hover:bg-[#7C3AED] hover:text-white"
                                                >
                                                    -
                                                </button>
                                                <span class="px-2.5 py-0.5 bg-[#F4F1FA] border-y border-[#0A090D] font-bold min-w-[30px] text-center">
                                                    {{ $selectedQty }}
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="incrementRefundQty({{ $item->id }})"
                                                    class="w-6 h-6 bg-white border border-[#0A090D] font-bold hover:bg-[#7C3AED] hover:text-white"
                                                >
                                                    +
                                                </button>
                                            </div>
                                        @else
                                            <span class="badge-dark !text-[9px] !py-0.5 !px-1.5">SUDAH REFUND</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Refund Parameters -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-[#F4F1FA] border-2 border-[#0A090D]">
                            <div>
                                <label class="block text-[10px] font-bold text-[#8C849B] mb-1">NOMINAL REFUND (IDR):</label>
                                <input
                                    type="number"
                                    wire:model="refundAmountInput"
                                    min="1"
                                    max="{{ $refundOrder->refundableAmount() }}"
                                    class="input-brutal w-full !py-2 text-sm font-bold"
                                >
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-[#8C849B] mb-1">SUMBER DANA REFUND:</label>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="$set('refundMethodInput', 'cash')"
                                        class="py-2 px-2 text-[10px] font-bold border border-[#0A090D] {{ $refundMethodInput === 'cash' ? 'bg-[#0A0812] text-white' : 'bg-white text-[#0A090D]' }}"
                                    >
                                        KAS LACI (CASH)
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="$set('refundMethodInput', 'non_cash')"
                                        class="py-2 px-2 text-[10px] font-bold border border-[#0A090D] {{ $refundMethodInput === 'non_cash' ? 'bg-[#0A0812] text-white' : 'bg-white text-[#0A090D]' }}"
                                    >
                                        NON-TUNAI / VA
                                    </button>
                                </div>
                            </div>
                            <div class="sm:col-span-2 flex items-center justify-between gap-2 pt-1">
                                <label class="inline-flex items-center gap-2 cursor-pointer text-[11px] font-bold">
                                    <input type="checkbox" wire:model="refundRestoreStock" class="checkbox-custom">
                                    <span>Kembalikan stok produk terpilih ke inventory</span>
                                </label>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-bold text-[#8C849B] mb-1">ALASAN REFUND (WAJIB):</label>
                                <input
                                    type="text"
                                    wire:model="refundReasonInput"
                                    placeholder="e.g. Salah menu / minuman tumpah / batal sebagian"
                                    class="input-brutal w-full !py-2 text-xs"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex items-center justify-between gap-2 flex-shrink-0">
                        <button
                            type="button"
                            wire:click="clearSelectedRefundOrder"
                            class="btn-outline !py-2 !px-3.5 text-xs font-mono font-bold"
                        >
                            BATAL
                        </button>
                        <button
                            type="button"
                            wire:click="processOrderRefund"
                            class="btn-solid !py-2.5 !px-4 text-xs font-mono font-bold !bg-[#FF5C5C] hover:!bg-[#EF4444] !text-[#0A090D] shadow-[3px_3px_0_#0A090D]"
                        >
                            PROSES REFUND (Rp {{ number_format($refundAmountInput, 0, ',', '.') }})
                        </button>
                    </div>
                @else
                    <div class="p-4 overflow-y-auto space-y-3 font-mono text-xs text-[#0A090D]">
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="orderHistorySearch"
                            placeholder="Cari nomor order (ZPOS-...) atau nama pelanggan..."
                            class="input-brutal w-full !py-2 text-xs font-bold"
                        >

                        <div class="border border-[#0A090D] divide-y divide-[#0A090D]/15 bg-white">
                            @forelse ($this->recentOrders as $histOrder)
                                <div class="p-3 flex items-center justify-between gap-3 hover:bg-[#F4F1FA]">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-display text-sm text-[#0A090D]">{{ $histOrder->order_number }}</span>
                                            <span class="px-1.5 py-0.5 text-[9px] font-bold border border-[#0A090D] {{ $histOrder->status->badgeClass() }}">
                                                {{ strtoupper($histOrder->status->value) }}
                                            </span>
                                            <span class="text-[10px] text-[#7C3AED] font-bold">
                                                {{ strtoupper($histOrder->latestPayment?->payment_method?->value ?? '-') }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-[#8C849B] mt-0.5">
                                            {{ $histOrder->customer_name }} · {{ $histOrder->created_at->format('d M Y H:i') }} · {{ $histOrder->items->sum('quantity') }} pcs
                                        </div>
                                    </div>
                                    <div class="text-right flex items-center gap-3 flex-shrink-0">
                                        <div>
                                            <div class="font-bold text-sm text-[#0A090D]">
                                                Rp {{ number_format($histOrder->total_amount, 0, ',', '.') }}
                                            </div>
                                            @if ($histOrder->refunds->sum('amount') > 0)
                                                <div class="text-[9px] text-red-600 font-bold">
                                                    Refunded: Rp {{ number_format($histOrder->refunds->sum('amount'), 0, ',', '.') }}
                                                </div>
                                            @endif
                                        </div>
                                        @if ($histOrder->isRefundable())
                                            <button
                                                type="button"
                                                wire:click="selectOrderForRefund({{ $histOrder->id }})"
                                                class="px-2.5 py-1.5 bg-[#0A0812] hover:bg-[#7C3AED] text-white text-[10px] font-bold border border-[#0A090D] shadow-[2px_2px_0_#7C3AED]"
                                            >
                                                REFUND
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-[#8C849B]">
                                    Belum ada transaksi yang tercatat.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="p-3 bg-[#F4F1FA] border-t-2 border-[#0A090D] flex justify-end flex-shrink-0">
                        <button
                            type="button"
                            wire:click="closeOrderHistoryModal"
                            class="btn-outline !py-2 !px-4 text-xs font-mono font-bold"
                        >
                            [ESC] TUTUP
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- ══════════════════════════════════════════════════════════
         PHASE 3.7: IN-APP WEBHOOK SIMULATOR & DEV TESTING TOOLBAR
         (Active only in APP_DEBUG=true environment)
         ══════════════════════════════════════════════════════════ -->
    @if (config('app.debug'))
        <div class="fixed bottom-0 inset-x-0 z-40 pointer-events-auto">
            @if ($showDevToolbar)
                <div class="bg-[#0A0812] border-t-2 border-[#7C3AED] shadow-[0_-4px_16px_rgba(0,0,0,0.5)] p-2.5 sm:px-4 text-white font-mono text-xs animate-in slide-in-from-bottom duration-200">
                    <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
                        <!-- Toolbar Title & Status -->
                        <div class="flex items-center gap-2.5">
                            <span class="badge-lilac !text-[9px] !py-0.5 !px-2 font-bold">DEV TOOLBAR</span>
                            <span class="text-xs font-bold text-[#DDD6FE]">MIDTRANS WEBHOOK SIMULATOR</span>
                            <span class="text-[#8C849B]">|</span>
                            <span class="text-[11px] text-gray-300">
                                ACTIVE ORDER: <strong class="text-[#C06BF0]">{{ $pendingOrderNumber ?? ($lastReceiptData['order_number'] ?? 'NONE') }}</strong>
                            </span>
                        </div>

                        <!-- Simulator Action Buttons -->
                        <div class="flex items-center gap-2 flex-wrap">
                            <button 
                                type="button" 
                                wire:click="simulateWebhookNotification('settlement')"
                                class="px-2.5 py-1 bg-[#7C3AED] hover:bg-[#5B1AA0] text-white text-[10px] font-bold border border-[#DDD6FE] shadow-[2px_2px_0_#0A090D] transition-transform active:translate-y-0.5"
                                title="Simulasikan notifikasi Webhook status 'settlement' dari Midtrans"
                            >
                                ⚡ [SIMULATE SETTLEMENT]
                            </button>

                            <button 
                                type="button" 
                                wire:click="simulateDuplicateWebhookTest"
                                class="px-2.5 py-1 bg-[#140C24] hover:bg-[#251542] text-[#C06BF0] text-[10px] font-bold border border-[#7C3AED] shadow-[2px_2px_0_#0A090D]"
                                title="Kirim webhook settlement duplikat untuk verifikasi idempotency & log payment_events"
                            >
                                🛡️ [TEST IDEMPOTENCY]
                            </button>

                            <button 
                                type="button" 
                                wire:click="simulateWebhookNotification('expire')"
                                class="px-2 py-1 bg-gray-800 hover:bg-gray-700 text-yellow-300 text-[10px] font-bold border border-gray-600"
                                title="Simulasikan notifikasi Webhook 'expire'"
                            >
                                [SIMULATE EXPIRE]
                            </button>

                            <button 
                                type="button" 
                                wire:click="toggleDevToolbar"
                                class="px-2 py-1 bg-transparent hover:bg-white/10 text-gray-400 hover:text-white text-[10px] font-bold ml-2"
                            >
                                [HIDE ▲]
                            </button>
                        </div>
                    </div>
                </div>
            @else
                <!-- Floating Mini Toggle Tab -->
                <div class="flex justify-end p-2 pointer-events-auto">
                    <button 
                        type="button" 
                        wire:click="toggleDevToolbar"
                        class="bg-[#0A0812] hover:bg-[#7C3AED] text-[#DDD6FE] hover:text-white px-2.5 py-1 border-2 border-[#0A090D] shadow-[2px_2px_0_#0A090D] text-[10px] font-mono font-bold flex items-center gap-1.5 transition-colors"
                    >
                        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                        <span>DEV TOOLBAR [▾]</span>
                    </button>
                </div>
            @endif
        </div>
    @endif

</div>

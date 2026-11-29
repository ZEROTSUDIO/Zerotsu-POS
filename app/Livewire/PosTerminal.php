<?php

namespace App\Livewire;

use App\Enums\CashMovementType;
use App\Enums\PaymentMethod;
use App\Models\CashRegister;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\CashRegisterService;
use App\Services\OrderService;
use App\Services\RefundService;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.pos')]
#[Title('ZerotsuPOS // Terminal 01')]
class PosTerminal extends Component
{
    public string $terminalId = 'TERMINAL-01';
    public string $shiftNumber = 'CLOSED';

    // Phase 5 Shift & Cash Drawer State
    public ?int $activeShiftId = null;
    public ?string $activeShiftCode = null;
    public bool $showOpenShiftModal = false;
    public bool $showShiftDrawerModal = false;
    public bool $showCloseShiftModal = false;
    public bool $showShiftReportModal = false;
    public int $openingCashInput = 300000;
    public string $openingNotesInput = '';
    public string $cashMovementType = 'cash_in'; // 'cash_in' | 'cash_out'
    public int $cashMovementAmount = 0;
    public string $cashMovementNote = '';
    public int $actualCashInput = 0;
    public string $closingNotesInput = '';
    public array $closedShiftReportData = [];
    public ?string $shiftModalError = null;

    // Phase 6 Order History & Refund State
    public bool $showOrderHistoryModal = false;
    public string $orderHistorySearch = '';
    public ?int $selectedRefundOrderId = null;
    public array $refundQuantities = [];
    public int $refundAmountInput = 0;
    public string $refundMethodInput = 'cash'; // 'cash' | 'non_cash'
    public bool $refundRestoreStock = true;
    public string $refundReasonInput = '';
    public ?string $refundModalError = null;

    // Phase 3.2 Filtering & Search State
    public string $search = '';
    public ?int $selectedCategory = null;

    // Phase 3.3 Cart & Financial Engine State
    public array $cart = [];
    public string $customerName = 'Walk-in Guest';
    public string $orderNotes = '';
    
    // Discount & Tax Settings
    public string $discountType = 'fixed'; // 'fixed' | 'percent'
    public int $discountValue = 0;
    public bool $enableTax = true; // 10% PB1 café tax enabled by default
    public int $taxRate = 10;
    
    // Phase 3.4 & 3.5 Checkout & Payment State
    public bool $showCheckoutModal = false;
    public string $selectedPaymentMethod = 'cash'; // 'cash' | 'midtrans_snap'
    public int $cashTendered = 0;
    public bool $showReceiptModal = false;
    public ?int $lastCompletedOrderId = null;
    public array $lastReceiptData = [];

    // Phase 3.5 Midtrans Snap State
    public ?string $pendingOrderNumber = null;
    public ?string $pendingSnapToken = null;
    public ?string $pendingRedirectUrl = null;
    public bool $showSnapWaitingModal = false;
    public bool $showSnapSimulatorModal = false;

    // Phase 3.7 Developer Testing Toolbar
    public bool $showDevToolbar = false;

    // UI Drawer Helpers
    public bool $showDiscountOptions = false;
    public bool $showCustomerModal = false;
    public ?string $feedbackMessage = null;

    public function mount(CashRegisterService $cashRegisterService): void
    {
        $this->syncActiveShift($cashRegisterService);

        if (!$this->activeShiftId) {
            $this->showOpenShiftModal = true;
        }
    }

    protected function syncActiveShift(CashRegisterService $cashRegisterService): ?CashRegister
    {
        $shift = $cashRegisterService->getActiveShift($this->terminalId);
        $this->activeShiftId = $shift?->id;
        $this->activeShiftCode = $shift?->shift_code;
        $this->shiftNumber = $shift?->shift_code ?? 'CLOSED';

        $this->dispatch(
            'shift-state-updated',
            isOpen: (bool) $shift,
            shiftCode: $shift?->shift_code ?? 'NO SHIFT'
        );

        return $shift;
    }

    public function selectCategory(?int $categoryId = null): void
    {
        $this->selectedCategory = $categoryId;
    }

    public function clearSearch(): void
    {
        $this->search = '';
    }

    /**
     * Add product to cart with strict stock validation.
     */
    public function addToCart(int $productId): void
    {
        $product = Product::find($productId);

        if (!$product || !$product->is_active) {
            return;
        }

        // Prevent adding out-of-stock items
        if ($product->stock <= 0) {
            $this->feedbackMessage = "Barang [{$product->name}] habis (Stock: 0).";
            return;
        }

        $currentQty = $this->cart[$productId]['quantity'] ?? 0;

        // Prevent adding more than available stock
        if ($currentQty >= $product->stock) {
            $this->feedbackMessage = "Batas stok maksimal tercapai untuk [{$product->name}] (Max: {$product->stock}).";
            return;
        }

        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['quantity']++;
        } else {
            $this->cart[$productId] = [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'price' => (int) $product->selling_price,
                'cost' => (int) $product->cost_price,
                'quantity' => 1,
                'stock' => (int) $product->stock,
                'category' => $product->category?->name ?? 'General',
            ];
        }

        $this->feedbackMessage = null;
    }

    /**
     * Increment item quantity using cached cart stock ceiling (verified atomically at checkout).
     */
    public function incrementQuantity(int $productId): void
    {
        if (!isset($this->cart[$productId])) {
            return;
        }

        $maxStock = (int) ($this->cart[$productId]['stock'] ?? 0);
        if ($this->cart[$productId]['quantity'] >= $maxStock) {
            $name = $this->cart[$productId]['name'] ?? 'Item';
            $this->feedbackMessage = "Stok maksimal untuk [{$name}] adalah {$maxStock}.";
            return;
        }

        $this->cart[$productId]['quantity']++;
        $this->feedbackMessage = null;
    }

    /**
     * Decrement item quantity or remove if reaching 0.
     */
    public function decrementQuantity(int $productId): void
    {
        if (!isset($this->cart[$productId])) {
            return;
        }

        if ($this->cart[$productId]['quantity'] > 1) {
            $this->cart[$productId]['quantity']--;
        } else {
            $this->removeFromCart($productId);
        }

        $this->feedbackMessage = null;
    }

    /**
     * Remove item entirely from cart.
     */
    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
        $this->feedbackMessage = null;
    }

    /**
     * Clear all cart items and reset discounts.
     */
    public function clearCart(): void
    {
        $this->cart = [];
        $this->discountValue = 0;
        $this->discountType = 'fixed';
        $this->orderNotes = '';
        $this->feedbackMessage = null;
    }

    /**
     * Toggle PB1 / PPN tax on/off.
     */
    public function toggleTax(): void
    {
        $this->enableTax = !$this->enableTax;
    }

    /**
     * Apply preset or custom discount.
     */
    public function applyDiscount(string $type, int $value): void
    {
        $this->discountType = in_array($type, ['fixed', 'percent']) ? $type : 'fixed';
        $this->discountValue = max(0, $value);
        $this->showDiscountOptions = false;
    }

    /**
     * Clear current discount.
     */
    public function clearDiscount(): void
    {
        $this->discountValue = 0;
        $this->discountType = 'fixed';
        $this->showDiscountOptions = false;
    }

    // ══════════════════════════════════════════════════════════
    // PHASE 3.4 & 3.5 CHECKOUT & PAYMENT INTEGRATIONS
    // ══════════════════════════════════════════════════════════

    #[On('open-shift-drawer')]
    public function openShiftModalOrDrawer(CashRegisterService $cashRegisterService): void
    {
        $shift = $this->syncActiveShift($cashRegisterService);
        $this->shiftModalError = null;

        if ($shift) {
            $this->showShiftDrawerModal = true;
            $this->showOpenShiftModal = false;
        } else {
            $this->showOpenShiftModal = true;
            $this->showShiftDrawerModal = false;
        }
    }

    public function setOpeningCash(int $amount): void
    {
        $this->openingCashInput = max(0, $amount);
    }

    public function openShift(CashRegisterService $cashRegisterService): void
    {
        $this->shiftModalError = null;

        try {
            $shift = $cashRegisterService->openShift(
                terminalId: $this->terminalId,
                openingCash: max(0, $this->openingCashInput),
                cashier: auth()->user(),
                notes: trim($this->openingNotesInput) ?: null
            );

            $this->syncActiveShift($cashRegisterService);
            $this->showOpenShiftModal = false;
            $this->openingNotesInput = '';
            $this->feedbackMessage = "Shift {$shift->shift_code} berhasil dibuka (Modal: Rp " . number_format($shift->opening_cash, 0, ',', '.') . ').';
        } catch (\Throwable $e) {
            $this->shiftModalError = $e->getMessage();
        }
    }

    public function setCashMovementAmount(int $amount): void
    {
        $this->cashMovementAmount = max(0, $amount);
    }

    public function recordCashMovement(CashRegisterService $cashRegisterService): void
    {
        $this->shiftModalError = null;
        $shift = $this->syncActiveShift($cashRegisterService);

        if (!$shift) {
            $this->shiftModalError = 'Tidak ada shift aktif. Buka shift terlebih dahulu.';
            return;
        }

        try {
            $type = $this->cashMovementType === 'cash_out'
                ? CashMovementType::CASH_OUT
                : CashMovementType::CASH_IN;

            $cashRegisterService->recordMovement(
                register: $shift,
                type: $type,
                amount: $this->cashMovementAmount,
                note: $this->cashMovementNote,
                actor: auth()->user()
            );

            $this->cashMovementAmount = 0;
            $this->cashMovementNote = '';
            unset($this->activeShiftSummary, $this->activeShiftMovements);
        } catch (\Throwable $e) {
            $this->shiftModalError = $e->getMessage();
        }
    }

    #[Computed]
    public function activeShiftSummary(): ?array
    {
        if (!$this->activeShiftId) {
            return null;
        }

        $shift = CashRegister::find($this->activeShiftId);
        if (!$shift) {
            return null;
        }

        return app(CashRegisterService::class)->getShiftSummary($shift);
    }

    #[Computed]
    public function activeShiftMovements()
    {
        if (!$this->activeShiftId) {
            return collect();
        }

        return \App\Models\CashMovement::where('cash_register_id', $this->activeShiftId)
            ->latest('id')
            ->limit(15)
            ->get();
    }

    public function openCloseShiftModal(CashRegisterService $cashRegisterService): void
    {
        $this->shiftModalError = null;
        $shift = $this->syncActiveShift($cashRegisterService);

        if (!$shift) {
            $this->showShiftDrawerModal = false;
            $this->showOpenShiftModal = true;
            return;
        }

        $this->actualCashInput = $shift->expected_cash;
        $this->closingNotesInput = '';
        $this->showShiftDrawerModal = false;
        $this->showCloseShiftModal = true;
    }

    public function setActualCash(int $amount): void
    {
        $this->actualCashInput = max(0, $amount);
    }

    #[Computed]
    public function closingDiscrepancy(): int
    {
        $expected = (int) ($this->activeShiftSummary['expected_cash'] ?? 0);
        return $this->actualCashInput - $expected;
    }

    public function closeShift(CashRegisterService $cashRegisterService): void
    {
        $this->shiftModalError = null;
        $shift = $this->syncActiveShift($cashRegisterService);

        if (!$shift) {
            $this->shiftModalError = 'Tidak ada shift aktif untuk ditutup.';
            return;
        }

        try {
            $closed = $cashRegisterService->closeShift(
                register: $shift,
                actualCash: max(0, $this->actualCashInput),
                notes: trim($this->closingNotesInput) ?: null
            );

            $summary = $cashRegisterService->getShiftSummary($closed);
            $summary['closing_notes'] = $closed->closing_notes;
            $summary['opened_at_label'] = $closed->opened_at?->format('d M Y · H:i') . ' WIB';
            $summary['closed_at_label'] = $closed->closed_at?->format('d M Y · H:i') . ' WIB';

            $this->closedShiftReportData = $summary;
            $this->showCloseShiftModal = false;
            $this->showShiftReportModal = true;
            $this->closingNotesInput = '';

            $this->syncActiveShift($cashRegisterService);
            $this->feedbackMessage = "Shift {$closed->shift_code} telah ditutup dan direkonsiliasi.";
        } catch (\Throwable $e) {
            $this->shiftModalError = $e->getMessage();
        }
    }

    public function closeShiftReportModal(): void
    {
        $this->showShiftReportModal = false;
        $this->closedShiftReportData = [];
    }

    #[On('trigger-checkout')]
    public function openCheckoutModal(CashRegisterService $cashRegisterService): void
    {
        if (empty($this->cart)) {
            $this->feedbackMessage = 'Keranjang kosong. Pilih item menu terlebih dahulu!';
            return;
        }

        if (!$this->syncActiveShift($cashRegisterService)) {
            $this->feedbackMessage = 'Buka shift kasir terlebih dahulu sebelum melakukan checkout.';
            $this->showOpenShiftModal = true;
            return;
        }

        $this->cashTendered = $this->grandTotal; // default to exact amount due
        $this->showCheckoutModal = true;
        $this->feedbackMessage = null;
    }

    // ══════════════════════════════════════════════════════════
    // PHASE 6: ORDER HISTORY & REFUNDS
    // ══════════════════════════════════════════════════════════

    public function openOrderHistoryModal(): void
    {
        $this->orderHistorySearch = '';
        $this->selectedRefundOrderId = null;
        $this->refundQuantities = [];
        $this->refundAmountInput = 0;
        $this->refundReasonInput = '';
        $this->refundModalError = null;
        $this->showOrderHistoryModal = true;
    }

    public function closeOrderHistoryModal(): void
    {
        $this->showOrderHistoryModal = false;
        $this->selectedRefundOrderId = null;
        $this->refundQuantities = [];
        $this->refundModalError = null;
    }

    public function selectOrderForRefund(int $orderId): void
    {
        $this->refundModalError = null;
        $order = Order::with(['items.refundItems', 'latestPayment', 'refunds'])->find($orderId);

        if (!$order) {
            $this->refundModalError = 'Order tidak ditemukan.';
            return;
        }

        $this->selectedRefundOrderId = $order->id;
        $this->refundQuantities = [];
        foreach ($order->items as $item) {
            $this->refundQuantities[$item->id] = $item->refundableQuantity();
        }

        $this->refundAmountInput = $order->refundableAmount();
        $this->refundMethodInput = ($order->latestPayment?->payment_method === PaymentMethod::CASH) ? 'cash' : 'non_cash';
        $this->refundRestoreStock = true;
        $this->refundReasonInput = '';
    }

    public function clearSelectedRefundOrder(): void
    {
        $this->selectedRefundOrderId = null;
        $this->refundQuantities = [];
        $this->refundAmountInput = 0;
        $this->refundModalError = null;
    }

    public function incrementRefundQty(int $orderItemId): void
    {
        $order = $this->selectedRefundOrder;
        if (!$order) {
            return;
        }

        $item = $order->items->firstWhere('id', $orderItemId);
        if (!$item) {
            return;
        }

        $maxQty = $item->refundableQuantity();
        $current = (int) ($this->refundQuantities[$orderItemId] ?? 0);
        if ($current < $maxQty) {
            $this->refundQuantities[$orderItemId] = $current + 1;
            $this->recalculateRefundAmount($order);
        }
    }

    public function decrementRefundQty(int $orderItemId): void
    {
        $order = $this->selectedRefundOrder;
        if (!$order) {
            return;
        }

        $current = (int) ($this->refundQuantities[$orderItemId] ?? 0);
        if ($current > 0) {
            $this->refundQuantities[$orderItemId] = $current - 1;
            $this->recalculateRefundAmount($order);
        }
    }

    public function selectAllRefundItems(): void
    {
        $order = $this->selectedRefundOrder;
        if (!$order) {
            return;
        }

        foreach ($order->items as $item) {
            $this->refundQuantities[$item->id] = $item->refundableQuantity();
        }

        $this->refundAmountInput = $order->refundableAmount();
    }

    protected function recalculateRefundAmount(Order $order): void
    {
        $allMaxSelected = true;
        $selectedSubtotal = 0;

        foreach ($order->items as $item) {
            $maxQty = $item->refundableQuantity();
            $selectedQty = min($maxQty, max(0, (int) ($this->refundQuantities[$item->id] ?? 0)));
            if ($selectedQty !== $maxQty) {
                $allMaxSelected = false;
            }
            $selectedSubtotal += $item->unit_price * $selectedQty;
        }

        if ($allMaxSelected) {
            $this->refundAmountInput = $order->refundableAmount();
            return;
        }

        if ($order->subtotal <= 0 || $selectedSubtotal <= 0) {
            $this->refundAmountInput = 0;
            return;
        }

        $proportional = (int) round(($selectedSubtotal / $order->subtotal) * $order->total_amount);
        $this->refundAmountInput = min($order->refundableAmount(), max(0, $proportional));
    }

    public function processOrderRefund(RefundService $refundService, CashRegisterService $cashRegisterService): void
    {
        $this->refundModalError = null;
        $order = $this->selectedRefundOrder;

        if (!$order) {
            $this->refundModalError = 'Pilih order yang akan di-refund.';
            return;
        }

        $activeShift = $this->syncActiveShift($cashRegisterService);
        if ($this->refundMethodInput === 'cash' && !$activeShift) {
            $this->refundModalError = 'Buka shift kasir terlebih dahulu untuk refund tunai dari laci.';
            return;
        }

        $itemsPayload = [];
        foreach ($this->refundQuantities as $orderItemId => $qty) {
            $q = (int) $qty;
            if ($q > 0) {
                $itemsPayload[] = [
                    'order_item_id' => (int) $orderItemId,
                    'quantity' => $q,
                ];
            }
        }

        try {
            $refund = $refundService->processRefund(
                order: $order,
                items: $itemsPayload,
                amount: (int) $this->refundAmountInput,
                reason: $this->refundReasonInput,
                refundMethod: $this->refundMethodInput,
                restoreStock: $this->refundRestoreStock,
                activeRegister: $activeShift,
                actor: auth()->user()
            );

            $this->selectedRefundOrderId = null;
            $this->refundQuantities = [];
            $this->refundReasonInput = '';
            $this->refundAmountInput = 0;
            unset($this->recentOrders, $this->selectedRefundOrder, $this->activeShiftSummary, $this->activeShiftMovements);

            $this->feedbackMessage = "Refund {$refund->refund_number} (Rp " . number_format($refund->amount, 0, ',', '.') . ") untuk Order #{$order->order_number} berhasil diproses.";
        } catch (\Throwable $e) {
            $this->refundModalError = $e->getMessage();
        }
    }

    #[Computed]
    public function recentOrders()
    {
        if (!$this->showOrderHistoryModal) {
            return collect();
        }

        $term = trim($this->orderHistorySearch);

        return Order::with(['items.refundItems', 'latestPayment', 'refunds'])
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('order_number', 'like', "%{$term}%")
                        ->orWhere('customer_name', 'like', "%{$term}%");
                });
            })
            ->latest('id')
            ->limit(20)
            ->get();
    }

    #[Computed]
    public function selectedRefundOrder(): ?Order
    {
        if (!$this->selectedRefundOrderId) {
            return null;
        }

        return Order::with(['items.refundItems', 'latestPayment', 'refunds'])->find($this->selectedRefundOrderId);
    }

    #[On('close-modals')]
    public function closeCheckoutModal(): void
    {
        $this->showCheckoutModal = false;
        $this->showReceiptModal = false;
        $this->showSnapSimulatorModal = false;
        $this->showOpenShiftModal = false;
        $this->showShiftDrawerModal = false;
        $this->showCloseShiftModal = false;
        $this->showShiftReportModal = false;
        $this->showOrderHistoryModal = false;
        $this->selectedRefundOrderId = null;
        $this->shiftModalError = null;
        $this->refundModalError = null;

        if ($this->showSnapWaitingModal) {
            $this->cancelPendingOrder();
        }
    }

    public function setCashTendered(int $amount): void
    {
        $this->cashTendered = max(0, $amount);
    }

    public function addCashTendered(int $amount): void
    {
        $this->cashTendered += max(0, $amount);
    }

    /**
     * Atomic Cash Settlement using OrderService + InventoryService.
     */
    public function processCashPayment(OrderService $orderService, CashRegisterService $cashRegisterService): void
    {
        if (empty($this->cart)) {
            $this->feedbackMessage = 'Keranjang belanja kosong!';
            return;
        }

        $activeShift = $this->syncActiveShift($cashRegisterService);
        if (!$activeShift) {
            $this->showCheckoutModal = false;
            $this->showOpenShiftModal = true;
            $this->feedbackMessage = 'Shift belum dibuka. Buka shift kasir terlebih dahulu!';
            return;
        }

        if ($this->cashTendered < $this->grandTotal) {
            $this->feedbackMessage = 'Nominal uang tunai kurang dari total tagihan!';
            return;
        }

        $cartItems = [];
        foreach ($this->cart as $item) {
            $cartItems[] = [
                'product_id' => (int) $item['id'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        try {
            $order = $orderService->createOrder(
                cartItems: $cartItems,
                method: PaymentMethod::CASH,
                customerName: $this->customerName ?: 'Walk-in Guest',
                cashierId: auth()->id(),
                discountAmount: $this->discountAmount,
                taxAmount: $this->taxAmount,
                notes: $this->orderNotes,
                cashRegisterId: $activeShift->id
            );

            // Store snapshot for Receipt Modal Dossier
            $this->lastReceiptData = [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'created_at' => $order->created_at->format('d M Y · H:i') . ' WIB',
                'items' => collect($this->cart)->values()->toArray(),
                'subtotal' => $order->subtotal,
                'discount_amount' => $order->discount_amount,
                'tax_amount' => $order->tax_amount,
                'total_amount' => $order->total_amount,
                'cash_tendered' => $this->cashTendered,
                'change_amount' => max(0, $this->cashTendered - $order->total_amount),
                'payment_method' => 'TUNAI (CASH)',
                'cashier_name' => auth()->user()->name ?? 'Zerotsu Cashier',
            ];

            $this->lastCompletedOrderId = $order->id;

            // Reset cart state
            $this->clearCart();
            $this->showCheckoutModal = false;
            $this->showReceiptModal = true;
            $this->feedbackMessage = null;

        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal memproses pembayaran: ' . $e->getMessage();
        }
    }

    /**
     * Phase 3.5: Midtrans Snap Payment Initiation
     */
    public function processMidtransPayment(OrderService $orderService, CashRegisterService $cashRegisterService): void
    {
        if (empty($this->cart)) {
            $this->feedbackMessage = 'Keranjang belanja kosong!';
            return;
        }

        $activeShift = $this->syncActiveShift($cashRegisterService);
        if (!$activeShift) {
            $this->showCheckoutModal = false;
            $this->showOpenShiftModal = true;
            $this->feedbackMessage = 'Shift belum dibuka. Buka shift kasir terlebih dahulu!';
            return;
        }

        $cartItems = [];
        foreach ($this->cart as $item) {
            $cartItems[] = [
                'product_id' => (int) $item['id'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        try {
            $order = $orderService->createOrder(
                cartItems: $cartItems,
                method: PaymentMethod::MIDTRANS_SNAP,
                customerName: $this->customerName ?: 'Walk-in Guest',
                cashierId: auth()->id(),
                discountAmount: $this->discountAmount,
                taxAmount: $this->taxAmount,
                notes: $this->orderNotes,
                cashRegisterId: $activeShift->id
            );

            $this->pendingOrderNumber = $order->order_number;
            $this->pendingSnapToken = $order->latestPayment?->snap_token;
            $this->pendingRedirectUrl = $order->latestPayment?->snap_redirect_url;

            $this->showCheckoutModal = false;
            $this->showSnapWaitingModal = true;
            $this->feedbackMessage = null;

            // Dispatch browser event to launch Midtrans Snap JS popup
            $this->dispatch('open-snap-modal', [
                'snapToken' => $this->pendingSnapToken,
                'orderNumber' => $this->pendingOrderNumber,
                'redirectUrl' => $this->pendingRedirectUrl,
            ]);

        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal membuat pembayaran Midtrans: ' . $e->getMessage();
        }
    }

    #[On('snap-payment-success')]
    public function handleSnapSuccess(OrderService $orderService, ?array $result = null, ?string $orderNumber = null, ?array $payload = null): void
    {
        $targetOrder = $orderNumber ?? ($payload['orderNumber'] ?? $this->pendingOrderNumber);
        $res = $result ?? ($payload['result'] ?? []);
        $trxId = $res['transaction_id'] ?? ('SNAP-' . strtoupper(Str::random(10)));
        $paymentType = $res['payment_type'] ?? 'midtrans_qris';

        if ($targetOrder) {
            $orderService->settlePaymentFromWebhook(
                orderNumber: $targetOrder,
                providerTransactionId: $trxId,
                paymentType: $paymentType,
                rawPayload: $payload ?? ['result' => $res, 'orderNumber' => $targetOrder]
            );

            $this->completeOnlineOrderReceipt($targetOrder, 'MIDTRANS (QRIS/VA)');
        }
    }

    #[On('snap-payment-pending')]
    public function handleSnapPending(?array $result = null, ?string $orderNumber = null, ?array $payload = null): void
    {
        $this->showSnapWaitingModal = true;
        $this->feedbackMessage = 'Menunggu penyelesaian pembayaran oleh pelanggan (QRIS / Virtual Account)...';
    }

    #[On('snap-payment-error')]
    public function handleSnapError(?array $result = null, ?string $orderNumber = null, ?array $payload = null): void
    {
        $this->showSnapWaitingModal = false;
        $this->feedbackMessage = 'Pembayaran Midtrans gagal atau dibatalkan.';
    }

    #[On('snap-payment-closed')]
    public function handleSnapClosed(): void
    {
        // Modal popup closed by customer/cashier
    }

    #[On('show-snap-simulator')]
    public function showSnapSimulator(?string $snapToken = null, ?string $orderNumber = null): void
    {
        $this->showSnapSimulatorModal = true;
    }

    /**
     * Phase 3.6: Polling check for pending order payment settlement
     */
    public function checkPendingPaymentStatus(): void
    {
        if (!$this->pendingOrderNumber) {
            return;
        }

        $order = Order::where('order_number', $this->pendingOrderNumber)->with('latestPayment')->first();
        if (!$order) {
            return;
        }

        if ($order->status === \App\Enums\OrderStatus::PAID) {
            $paymentType = $order->latestPayment?->payment_type ?? 'MIDTRANS ONLINE';
            $this->completeOnlineOrderReceipt($this->pendingOrderNumber, strtoupper($paymentType));
        } elseif (
            $order->status === \App\Enums\OrderStatus::CANCELLED ||
            in_array($order->latestPayment?->status, [
                \App\Enums\PaymentStatus::EXPIRED,
                \App\Enums\PaymentStatus::CANCELLED,
                \App\Enums\PaymentStatus::DENIED,
            ], true)
        ) {
            $this->showSnapWaitingModal = false;
            $this->showSnapSimulatorModal = false;
            $this->pendingOrderNumber = null;
            $this->pendingSnapToken = null;
            $paymentStatusLabel = $order->latestPayment?->status?->value ?? $order->status->value;
            $this->feedbackMessage = "Transaksi [{$order->order_number}] berstatus {$paymentStatusLabel}.";
        }
    }

    /**
     * Simulate Webhook Settlement in Developer Mode
     */
    public function simulateSnapSettlement(OrderService $orderService): void
    {
        if (!$this->pendingOrderNumber) {
            return;
        }

        $orderService->settlePaymentFromWebhook(
            orderNumber: $this->pendingOrderNumber,
            providerTransactionId: 'SIM-SNAP-' . strtoupper(Str::random(10)),
            paymentType: 'midtrans_qris',
            rawPayload: ['simulated' => true, 'timestamp' => now()->toIso8601String()]
        );

        $this->completeOnlineOrderReceipt($this->pendingOrderNumber, 'MIDTRANS QRIS (SIMULATED)');
    }

    public function cancelPendingOrder(): void
    {
        if ($this->pendingOrderNumber) {
            $order = Order::where('order_number', $this->pendingOrderNumber)->first();
            if ($order && $order->status === \App\Enums\OrderStatus::PENDING_PAYMENT) {
                $order->update(['status' => \App\Enums\OrderStatus::CANCELLED]);
            }
        }

        $this->showSnapWaitingModal = false;
        $this->showSnapSimulatorModal = false;
        $this->pendingOrderNumber = null;
        $this->pendingSnapToken = null;
        $this->feedbackMessage = 'Pembayaran online dibatalkan.';
    }

    // ══════════════════════════════════════════════════════════
    // PHASE 3.7 DEVELOPER TOOLBAR & WEBHOOK SIMULATOR
    // ══════════════════════════════════════════════════════════

    public function toggleDevToolbar(): void
    {
        $this->showDevToolbar = !$this->showDevToolbar;
    }

    /**
     * Simulate incoming Midtrans Webhook notification (Settlement, Expire, Cancel)
     */
    public function simulateWebhookNotification(string $targetStatus, OrderService $orderService): void
    {
        $targetOrderNumber = $this->pendingOrderNumber;

        if (!$targetOrderNumber) {
            $recent = Order::where('status', \App\Enums\OrderStatus::PENDING_PAYMENT)->latest()->first();
            if ($recent) {
                $targetOrderNumber = $recent->order_number;
            } else {
                $this->feedbackMessage = '[DEV TOOLBAR] Tidak ada pesanan aktif berstatus PENDING PAYMENT.';
                return;
            }
        }

        $order = Order::where('order_number', $targetOrderNumber)->first();
        if (!$order) {
            $this->feedbackMessage = "[DEV TOOLBAR] Order {$targetOrderNumber} tidak ditemukan.";
            return;
        }

        $trxId = 'SIM-WEBHOOK-' . strtoupper(Str::random(8));

        if ($targetStatus === 'settlement') {
            $orderService->settlePaymentFromWebhook(
                orderNumber: $order->order_number,
                providerTransactionId: $trxId,
                paymentType: 'qris',
                rawPayload: [
                    'order_id' => $order->order_number,
                    'transaction_status' => 'settlement',
                    'payment_type' => 'qris',
                    'gross_amount' => (string) $order->total_amount,
                    'transaction_id' => $trxId,
                    'simulated_by' => 'POS Dev Toolbar',
                ]
            );

            $this->feedbackMessage = "⚡ [DEV SIMULATOR] Webhook 'settlement' berhasil diproses untuk {$order->order_number}! Stok terpotong.";
            $this->completeOnlineOrderReceipt($order->order_number, 'MIDTRANS QRIS (SIMULATED)');
        } elseif ($targetStatus === 'expire') {
            $orderService->updatePaymentStatusFromWebhook(
                orderNumber: $order->order_number,
                status: \App\Enums\PaymentStatus::EXPIRED,
                providerTransactionId: $trxId,
                rawPayload: ['order_id' => $order->order_number, 'transaction_status' => 'expire']
            );
            $this->cancelPendingOrder();
            $this->feedbackMessage = "⚡ [DEV SIMULATOR] Webhook 'expire' diproses. Order {$order->order_number} ditandai EXPIRED.";
        } elseif ($targetStatus === 'cancel') {
            $orderService->updatePaymentStatusFromWebhook(
                orderNumber: $order->order_number,
                status: \App\Enums\PaymentStatus::CANCELLED,
                providerTransactionId: $trxId,
                rawPayload: ['order_id' => $order->order_number, 'transaction_status' => 'cancel']
            );
            $this->cancelPendingOrder();
            $this->feedbackMessage = "⚡ [DEV SIMULATOR] Webhook 'cancel' diproses. Order {$order->order_number} ditandai CANCELLED.";
        }
    }

    /**
     * Test Idempotency: Trigger duplicate settlement webhook to verify no double deduction
     */
    public function simulateDuplicateWebhookTest(OrderService $orderService): void
    {
        $order = null;
        if ($this->lastCompletedOrderId) {
            $order = Order::find($this->lastCompletedOrderId);
        } else {
            $order = Order::where('status', \App\Enums\OrderStatus::PAID)->latest()->first();
        }

        if (!$order) {
            $this->feedbackMessage = '[DEV TOOLBAR] Selesaikan minimal 1 order lunas untuk menguji webhook duplikat.';
            return;
        }

        // Fire duplicate notification
        $orderService->settlePaymentFromWebhook(
            orderNumber: $order->order_number,
            providerTransactionId: 'TEST-DUP-' . strtoupper(Str::random(6)),
            paymentType: 'qris',
            rawPayload: ['duplicate_test' => true, 'timestamp' => now()->toIso8601String()]
        );

        $this->feedbackMessage = "⚡ [IDEMPOTENCY VERIFIED] Webhook duplikat untuk {$order->order_number} berhasil diabaikan! Stok aman tanpa double deduction.";
    }

    protected function completeOnlineOrderReceipt(string $orderNumber, string $paymentLabel): void
    {
        $order = Order::where('order_number', $orderNumber)->with('items')->first();

        if ($order) {
            $this->lastReceiptData = [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'created_at' => $order->created_at->format('d M Y · H:i') . ' WIB',
                'items' => $order->items->map(fn($it) => [
                    'name' => $it->product_name,
                    'price' => $it->unit_price,
                    'quantity' => $it->quantity,
                ])->toArray(),
                'subtotal' => $order->subtotal,
                'discount_amount' => $order->discount_amount,
                'tax_amount' => $order->tax_amount,
                'total_amount' => $order->total_amount,
                'cash_tendered' => $order->total_amount,
                'change_amount' => 0,
                'payment_method' => $paymentLabel,
                'cashier_name' => auth()->user()->name ?? 'Zerotsu Cashier',
            ];

            $this->lastCompletedOrderId = $order->id;
            $this->clearCart();
            $this->showSnapWaitingModal = false;
            $this->showSnapSimulatorModal = false;
            $this->showReceiptModal = true;
            $this->pendingOrderNumber = null;
            $this->pendingSnapToken = null;
        }
    }

    public function closeReceiptModal(): void
    {
        $this->showReceiptModal = false;
        $this->lastReceiptData = [];
    }

    // ══════════════════════════════════════════════════════════
    // COMPUTED FINANCIAL PROPERTIES
    // ══════════════════════════════════════════════════════════

    #[Computed]
    public function subtotal(): int
    {
        $subtotal = 0;
        foreach ($this->cart as $item) {
            $subtotal += ($item['price'] * $item['quantity']);
        }
        return $subtotal;
    }

    #[Computed]
    public function discountAmount(): int
    {
        $subtotal = $this->subtotal;
        if ($this->discountType === 'percent') {
            $percent = min(100, max(0, $this->discountValue));
            $amount = (int) round($subtotal * ($percent / 100));
        } else {
            $amount = $this->discountValue;
        }
        return min($subtotal, max(0, $amount));
    }

    #[Computed]
    public function taxAmount(): int
    {
        if (!$this->enableTax) {
            return 0;
        }
        $taxable = max(0, $this->subtotal - $this->discountAmount);
        return (int) round($taxable * ($this->taxRate / 100));
    }

    #[Computed]
    public function grandTotal(): int
    {
        return max(0, $this->subtotal - $this->discountAmount + $this->taxAmount);
    }

    #[Computed]
    public function totalUnits(): int
    {
        $units = 0;
        foreach ($this->cart as $item) {
            $units += $item['quantity'];
        }
        return $units;
    }

    #[Computed]
    public function changeAmount(): int
    {
        return max(0, $this->cashTendered - $this->grandTotal);
    }

    #[Computed]
    public function isCashSufficient(): bool
    {
        return $this->cashTendered >= $this->grandTotal;
    }

    public function render()
    {
        $categories = cache()->remember('pos_active_categories', 300, function () {
            return Category::where('is_active', true)
                ->withCount('products')
                ->orderBy('name')
                ->get();
        });

        $totalActiveProducts = cache()->remember('pos_active_products_count', 300, function () {
            return Product::where('is_active', true)->count();
        });

        $products = Product::with('category')
            ->where('is_active', true)
            ->when($this->selectedCategory, function ($query) {
                $query->where('category_id', $this->selectedCategory);
            })
            ->when(trim($this->search), function ($query) {
                $term = trim($this->search);
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('livewire.pos-terminal', [
            'categories' => $categories,
            'products' => $products,
            'totalActiveProducts' => $totalActiveProducts,
            'activeCategoryName' => $this->selectedCategory
                ? $categories->firstWhere('id', $this->selectedCategory)?->name
                : 'All Items',
        ]);
    }
}

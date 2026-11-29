<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RefundService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected CashRegisterService $cashRegisterService
    ) {}

    /**
     * Refund all remaining items and remaining balance of an order.
     */
    public function refundFullOrder(
        Order $order,
        string $reason,
        string $refundMethod = 'cash',
        bool $restoreStock = true,
        ?CashRegister $activeRegister = null,
        ?User $actor = null
    ): Refund {
        $order->loadMissing('items.refundItems');

        $items = [];
        foreach ($order->items as $item) {
            $remainingQty = $item->refundableQuantity();
            if ($remainingQty > 0) {
                $items[] = [
                    'order_item_id' => $item->id,
                    'quantity' => $remainingQty,
                ];
            }
        }

        return $this->processRefund(
            order: $order,
            items: $items,
            amount: $order->refundableAmount(),
            reason: $reason,
            refundMethod: $refundMethod,
            restoreStock: $restoreStock,
            activeRegister: $activeRegister,
            actor: $actor
        );
    }

    /**
     * Process a full or partial refund atomically with stock restoration and drawer audit.
     *
     * @param array<int, array{order_item_id: int, quantity: int}> $items
     */
    public function processRefund(
        Order $order,
        array $items,
        int $amount,
        string $reason,
        string $refundMethod = 'cash',
        bool $restoreStock = true,
        ?CashRegister $activeRegister = null,
        ?User $actor = null
    ): Refund {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Alasan refund wajib diisi.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal refund harus lebih besar dari 0.');
        }

        if (!in_array($refundMethod, ['cash', 'non_cash'], true)) {
            throw new InvalidArgumentException('Metode refund tidak valid.');
        }

        return DB::transaction(function () use (
            $order,
            $items,
            $amount,
            $cleanReason,
            $refundMethod,
            $restoreStock,
            $activeRegister,
            $actor
        ) {
            $lockedOrder = Order::where('id', $order->id)
                ->with(['items.refundItems', 'refunds'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($lockedOrder->status, [OrderStatus::PAID, OrderStatus::PARTIALLY_REFUNDED], true)) {
                throw new DomainException("Order #{$lockedOrder->order_number} tidak dapat di-refund (Status: {$lockedOrder->status->value}).");
            }

            $alreadyRefunded = (int) $lockedOrder->refunds->sum('amount');
            $remainingRefundable = max(0, $lockedOrder->total_amount - $alreadyRefunded);

            if ($remainingRefundable <= 0) {
                throw new DomainException("Order #{$lockedOrder->order_number} sudah di-refund sepenuhnya.");
            }

            if ($amount > $remainingRefundable) {
                throw new DomainException("Nominal refund (Rp " . number_format($amount, 0, ',', '.') . ") melebihi sisa yang dapat di-refund (Rp " . number_format($remainingRefundable, 0, ',', '.') . ").");
            }

            // Validate selected items & remaining refundable quantities
            $refundItemRows = [];
            $stockRestorePayload = [];

            foreach ($items as $entry) {
                $qty = (int) ($entry['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                /** @var OrderItem|null $orderItem */
                $orderItem = $lockedOrder->items->firstWhere('id', (int) ($entry['order_item_id'] ?? 0));
                if (!$orderItem) {
                    throw new InvalidArgumentException('Item order tidak valid untuk refund.');
                }

                $alreadyRefundedQty = (int) $orderItem->refundItems->sum('quantity');
                $remainingItemQty = max(0, $orderItem->quantity - $alreadyRefundedQty);

                if ($qty > $remainingItemQty) {
                    throw new DomainException("Jumlah refund [{$orderItem->product_name}] ({$qty}) melebihi sisa item ({$remainingItemQty}).");
                }

                $refundItemRows[] = [
                    'order_item_id' => $orderItem->id,
                    'product_id' => $orderItem->product_id,
                    'product_name' => $orderItem->product_name,
                    'quantity' => $qty,
                    'unit_price' => $orderItem->unit_price,
                    'subtotal' => $orderItem->unit_price * $qty,
                ];

                if ($orderItem->product_id) {
                    $stockRestorePayload[] = [
                        'product_id' => $orderItem->product_id,
                        'quantity' => $qty,
                    ];
                }
            }

            $payment = Payment::where('order_id', $lockedOrder->id)
                ->whereIn('status', [PaymentStatus::SETTLEMENT, PaymentStatus::REFUNDED])
                ->latest('id')
                ->first();

            if ($payment && ($alreadyRefunded + $amount) > $payment->amount) {
                throw new DomainException('Total refund melebihi nominal pembayaran asli.');
            }

            $newTotalRefunded = $alreadyRefunded + $amount;
            $isFullRefund = $newTotalRefunded >= $lockedOrder->total_amount;

            $refund = Refund::create([
                'refund_number' => $this->generateRefundNumber(),
                'order_id' => $lockedOrder->id,
                'payment_id' => $payment?->id,
                'cash_register_id' => $refundMethod === 'cash' ? $activeRegister?->id : null,
                'refunded_by' => $actor?->id,
                'type' => $isFullRefund ? 'full' : 'partial',
                'refund_method' => $refundMethod,
                'amount' => $amount,
                'restore_stock' => $restoreStock,
                'reason' => $cleanReason,
                'refunded_at' => now(),
            ]);

            foreach ($refundItemRows as $row) {
                $refund->items()->create($row);
            }

            $lockedOrder->update([
                'status' => $isFullRefund ? OrderStatus::REFUNDED : OrderStatus::PARTIALLY_REFUNDED,
            ]);

            if ($payment) {
                if ($isFullRefund) {
                    $payment->update(['status' => PaymentStatus::REFUNDED]);
                }

                PaymentEvent::create([
                    'payment_id' => $payment->id,
                    'event_type' => $isFullRefund ? 'refund_full' : 'refund_partial',
                    'provider_event_id' => $refund->refund_number,
                    'payload' => [
                        'refund_number' => $refund->refund_number,
                        'amount' => $amount,
                        'refund_method' => $refundMethod,
                        'reason' => $cleanReason,
                    ],
                    'processed_at' => now(),
                ]);
            }

            if ($restoreStock && !empty($stockRestorePayload)) {
                $this->inventoryService->restoreItemsForRefund(
                    order: $lockedOrder,
                    refund: $refund,
                    itemsToRestore: $stockRestorePayload,
                    actor: $actor
                );
            }

            if ($refundMethod === 'cash' && $activeRegister) {
                $this->cashRegisterService->recordMovement(
                    register: $activeRegister,
                    type: CashMovementType::REFUND_CASH,
                    amount: $amount,
                    note: "Refund Order #{$lockedOrder->order_number} ({$refund->refund_number})",
                    reference: $refund,
                    actor: $actor
                );
            }

            return $refund->fresh(['items', 'order', 'payment']);
        });
    }

    protected function generateRefundNumber(): string
    {
        $prefix = 'RFD-' . date('Ymd') . '-';
        $sequence = Refund::whereDate('created_at', today())->count() + 1;

        do {
            $code = $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Refund::where('refund_number', $code)->exists());

        return $code;
    }
}

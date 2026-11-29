<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\CashRegisterStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CashRegisterService
{
    /**
     * Retrieve the currently open shift for a terminal, if any.
     */
    public function getActiveShift(string $terminalId = 'TERMINAL-01'): ?CashRegister
    {
        return CashRegister::where('terminal_id', $terminalId)
            ->where('status', CashRegisterStatus::OPEN)
            ->latest('opened_at')
            ->first();
    }

    /**
     * Open a new cashier shift with initial drawer cash and opening ledger entry.
     */
    public function openShift(
        string $terminalId,
        int $openingCash,
        ?User $cashier = null,
        ?string $notes = null,
        ?string $cashierName = null
    ): CashRegister {
        if ($openingCash < 0) {
            throw new InvalidArgumentException('Modal awal tidak boleh bernilai negatif.');
        }

        return DB::transaction(function () use ($terminalId, $openingCash, $cashier, $notes, $cashierName) {
            $existing = CashRegister::where('terminal_id', $terminalId)
                ->where('status', CashRegisterStatus::OPEN)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new DomainException("Terminal {$terminalId} sudah memiliki shift aktif ({$existing->shift_code}).");
            }

            $register = CashRegister::create([
                'shift_code' => $this->generateShiftCode(),
                'terminal_id' => $terminalId,
                'cashier_id' => $cashier?->id,
                'cashier_name' => $cashier?->name ?? ($cashierName ?: 'Zerotsu Cashier'),
                'opening_cash' => $openingCash,
                'expected_cash' => $openingCash,
                'status' => CashRegisterStatus::OPEN,
                'opening_notes' => $notes,
                'opened_at' => now(),
            ]);

            CashMovement::create([
                'cash_register_id' => $register->id,
                'type' => CashMovementType::OPENING,
                'amount' => $openingCash,
                'balance_before' => 0,
                'balance_after' => $openingCash,
                'note' => $notes ?: 'Modal awal pembukaan shift',
                'created_by' => $cashier?->id,
            ]);

            return $register->fresh(['movements']);
        });
    }

    /**
     * Record an atomic drawer cash movement (cash in, cash out, cash sale, refund).
     */
    public function recordMovement(
        CashRegister $register,
        CashMovementType $type,
        int $amount,
        string $note,
        ?Model $reference = null,
        ?User $actor = null
    ): CashMovement {
        if ($type === CashMovementType::OPENING) {
            throw new InvalidArgumentException('Gunakan openShift() untuk mencatat modal awal.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal mutasi kas harus lebih besar dari 0.');
        }

        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw new InvalidArgumentException('Catatan mutasi kas wajib diisi.');
        }

        return DB::transaction(function () use ($register, $type, $amount, $cleanNote, $reference, $actor) {
            $locked = CashRegister::where('id', $register->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== CashRegisterStatus::OPEN) {
                throw new DomainException("Shift {$locked->shift_code} sudah ditutup.");
            }

            $delta = $type->isCredit() ? $amount : -$amount;
            $balanceBefore = $locked->expected_cash;
            $balanceAfter = $balanceBefore + $delta;

            if ($balanceAfter < 0) {
                throw new DomainException('Saldo kas laci tidak mencukupi untuk pengeluaran ini.');
            }

            $locked->update([
                'expected_cash' => $balanceAfter,
            ]);

            return CashMovement::create([
                'cash_register_id' => $locked->id,
                'type' => $type,
                'amount' => $delta,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $reference ? $reference::class : null,
                'reference_id' => $reference?->getKey(),
                'note' => $cleanNote,
                'created_by' => $actor?->id,
            ]);
        });
    }

    /**
     * Record a cash sale in the active shift drawer (idempotent per order).
     */
    public function recordCashSale(CashRegister $register, Order $order, ?User $actor = null): ?CashMovement
    {
        $alreadyRecorded = CashMovement::where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('type', CashMovementType::SALE_CASH)
            ->exists();

        if ($alreadyRecorded || $order->total_amount <= 0) {
            return null;
        }

        return $this->recordMovement(
            register: $register,
            type: CashMovementType::SALE_CASH,
            amount: $order->total_amount,
            note: "Penjualan Tunai Order #{$order->order_number}",
            reference: $order,
            actor: $actor
        );
    }

    /**
     * Close the active shift, record physical count, and compute cash discrepancy.
     */
    public function closeShift(CashRegister $register, int $actualCash, ?string $notes = null): CashRegister
    {
        if ($actualCash < 0) {
            throw new InvalidArgumentException('Jumlah uang fisik tidak boleh negatif.');
        }

        return DB::transaction(function () use ($register, $actualCash, $notes) {
            $locked = CashRegister::where('id', $register->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== CashRegisterStatus::OPEN) {
                throw new DomainException("Shift {$locked->shift_code} sudah ditutup sebelumnya.");
            }

            $difference = $actualCash - $locked->expected_cash;

            $locked->update([
                'actual_cash' => $actualCash,
                'difference' => $difference,
                'status' => CashRegisterStatus::CLOSED,
                'closing_notes' => $notes,
                'closed_at' => now(),
            ]);

            return $locked->fresh(['movements', 'orders']);
        });
    }

    /**
     * Compute end-of-shift reconciliation and sales breakdown summary.
     */
    public function getShiftSummary(CashRegister $register): array
    {
        $movements = $register->movements()->get();

        $cashInTotal = (int) $movements
            ->where('type', CashMovementType::CASH_IN)
            ->sum('amount');

        $cashOutTotal = (int) abs(
            $movements->where('type', CashMovementType::CASH_OUT)->sum('amount')
        );

        $cashRefundsTotal = (int) abs(
            $movements->where('type', CashMovementType::REFUND_CASH)->sum('amount')
        );

        $paidOrders = Order::where('cash_register_id', $register->id)
            ->whereIn('status', [
                OrderStatus::PAID,
                OrderStatus::PARTIALLY_REFUNDED,
                OrderStatus::REFUNDED,
            ])
            ->with('latestPayment')
            ->get();

        $cashOrders = $paidOrders->filter(
            fn (Order $order) => $order->latestPayment?->payment_method === PaymentMethod::CASH
        );

        $midtransOrders = $paidOrders->filter(
            fn (Order $order) => in_array(
                $order->latestPayment?->payment_method,
                [PaymentMethod::MIDTRANS_SNAP, PaymentMethod::MIDTRANS_QRIS],
                true
            )
        );

        $pendingOrdersCount = Order::where('cash_register_id', $register->id)
            ->where('status', OrderStatus::PENDING_PAYMENT)
            ->count();

        $cashSalesTotal = (int) $cashOrders->sum('total_amount');
        $midtransSalesTotal = (int) $midtransOrders->sum('total_amount');

        return [
            'shift_code' => $register->shift_code,
            'terminal_id' => $register->terminal_id,
            'cashier_name' => $register->cashier_name,
            'status' => $register->status->value,
            'opened_at' => $register->opened_at,
            'closed_at' => $register->closed_at,
            'opening_cash' => $register->opening_cash,
            'cash_sales_total' => $cashSalesTotal,
            'cash_sales_count' => $cashOrders->count(),
            'midtrans_sales_total' => $midtransSalesTotal,
            'midtrans_sales_count' => $midtransOrders->count(),
            'gross_sales_total' => $cashSalesTotal + $midtransSalesTotal,
            'total_paid_orders' => $paidOrders->count(),
            'pending_orders_count' => $pendingOrdersCount,
            'cash_in_total' => $cashInTotal,
            'cash_out_total' => $cashOutTotal,
            'cash_refunds_total' => $cashRefundsTotal,
            'expected_cash' => $register->expected_cash,
            'actual_cash' => $register->actual_cash,
            'difference' => $register->difference,
        ];
    }

    protected function generateShiftCode(): string
    {
        $prefix = 'SHIFT-' . date('Ymd') . '-';
        $sequence = CashRegister::whereDate('opened_at', today())->count() + 1;

        do {
            $code = $prefix . str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
            $sequence++;
        } while (CashRegister::where('shift_code', $code)->exists());

        return $code;
    }
}

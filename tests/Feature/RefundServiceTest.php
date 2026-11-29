<?php

namespace Tests\Feature;

use App\Enums\CashMovementType;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\OrderService;
use App\Services\RefundService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefundServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CashRegisterService $cashRegisterService;
    protected OrderService $orderService;
    protected RefundService $refundService;
    protected Product $coffee;
    protected Product $pastry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashRegisterService = app(CashRegisterService::class);
        $this->orderService = app(OrderService::class);
        $this->refundService = app(RefundService::class);

        $category = Category::create(['name' => 'Menu', 'slug' => 'menu', 'is_active' => true]);
        $this->coffee = Product::create([
            'category_id' => $category->id,
            'sku' => 'KOP-01',
            'name' => 'Latte',
            'cost_price' => 8000,
            'selling_price' => 25000,
            'stock' => 20,
            'minimum_stock' => 3,
            'unit' => 'cup',
            'is_active' => true,
        ]);
        $this->pastry = Product::create([
            'category_id' => $category->id,
            'sku' => 'PST-01',
            'name' => 'Croissant',
            'cost_price' => 10000,
            'selling_price' => 20000,
            'stock' => 10,
            'minimum_stock' => 2,
            'unit' => 'pcs',
            'is_active' => true,
        ]);
    }

    public function test_full_cash_refund_restores_stock_marks_order_refunded_and_deducts_drawer(): void
    {
        $cashier = User::factory()->create();
        $register = $this->cashRegisterService->openShift('TERMINAL-01', 200000, $cashier);

        $order = $this->orderService->createOrder(
            cartItems: [
                ['product_id' => $this->coffee->id, 'quantity' => 2],
                ['product_id' => $this->pastry->id, 'quantity' => 1],
            ],
            method: PaymentMethod::CASH,
            cashierId: $cashier->id,
            cashRegisterId: $register->id
        );

        // 50,000 + 20,000 = 70,000; stock: coffee=18, pastry=9; drawer=270,000
        $this->assertSame(18, $this->coffee->fresh()->stock);
        $this->assertSame(9, $this->pastry->fresh()->stock);
        $this->assertSame(270000, $register->fresh()->expected_cash);

        $refund = $this->refundService->refundFullOrder(
            order: $order,
            reason: 'Pelanggan salah pesan',
            refundMethod: 'cash',
            restoreStock: true,
            activeRegister: $register->fresh(),
            actor: $cashier
        );

        $this->assertSame('full', $refund->type);
        $this->assertSame(70000, $refund->amount);
        $this->assertSame(OrderStatus::REFUNDED, $order->fresh()->status);
        $this->assertSame(PaymentStatus::REFUNDED, $order->latestPayment->fresh()->status);
        $this->assertSame(20, $this->coffee->fresh()->stock);
        $this->assertSame(10, $this->pastry->fresh()->stock);
        $this->assertSame(200000, $register->fresh()->expected_cash);

        $this->assertDatabaseHas('cash_movements', [
            'cash_register_id' => $register->id,
            'type' => CashMovementType::REFUND_CASH->value,
            'amount' => -70000,
        ]);

        $this->assertSame(2, InventoryMovement::where('type', InventoryMovementType::REFUND)->count());
    }

    public function test_partial_refund_restores_partial_stock_and_guards_over_refund(): void
    {
        $register = $this->cashRegisterService->openShift('TERMINAL-01', 300000);

        $order = $this->orderService->createOrder(
            cartItems: [
                ['product_id' => $this->coffee->id, 'quantity' => 3], // 75,000
            ],
            method: PaymentMethod::CASH,
            cashRegisterId: $register->id
        );

        $orderItem = $order->items->first();

        // First partial refund: 1 cup (25,000)
        $firstRefund = $this->refundService->processRefund(
            order: $order,
            items: [['order_item_id' => $orderItem->id, 'quantity' => 1]],
            amount: 25000,
            reason: '1 cup tumpah',
            refundMethod: 'cash',
            restoreStock: true,
            activeRegister: $register->fresh()
        );

        $this->assertSame('partial', $firstRefund->type);
        $this->assertSame(OrderStatus::PARTIALLY_REFUNDED, $order->fresh()->status);
        $this->assertSame(PaymentStatus::SETTLEMENT, $order->latestPayment->fresh()->status);
        $this->assertSame(18, $this->coffee->fresh()->stock);
        $this->assertSame(350000, $register->fresh()->expected_cash);

        // Guard: exceeding remaining amount (50,000) must throw
        try {
            $this->refundService->processRefund(
                order: $order->fresh(),
                items: [['order_item_id' => $orderItem->id, 'quantity' => 1]],
                amount: 60000,
                reason: 'Over refund test',
                refundMethod: 'non_cash'
            );
            $this->fail('Expected DomainException for exceeding refundable amount.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('melebihi sisa', $e->getMessage());
        }

        // Guard: exceeding remaining item quantity (2) must throw
        try {
            $this->refundService->processRefund(
                order: $order->fresh(),
                items: [['order_item_id' => $orderItem->id, 'quantity' => 3]],
                amount: 25000,
                reason: 'Over qty test',
                refundMethod: 'non_cash'
            );
            $this->fail('Expected DomainException for exceeding refundable item quantity.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('melebihi sisa item', $e->getMessage());
        }

        // Second refund clears remaining 50,000 (non-cash so drawer stays 350,000)
        $secondRefund = $this->refundService->processRefund(
            order: $order->fresh(),
            items: [['order_item_id' => $orderItem->id, 'quantity' => 2]],
            amount: 50000,
            reason: 'Sisa pesanan dibatalkan',
            refundMethod: 'non_cash',
            restoreStock: false
        );

        $this->assertSame('full', $secondRefund->type);
        $this->assertSame(OrderStatus::REFUNDED, $order->fresh()->status);
        $this->assertSame(PaymentStatus::REFUNDED, $order->latestPayment->fresh()->status);
        $this->assertSame(18, $this->coffee->fresh()->stock);
        $this->assertSame(350000, $register->fresh()->expected_cash);
    }
}

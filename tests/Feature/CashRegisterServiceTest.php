<?php

namespace Tests\Feature;

use App\Enums\CashMovementType;
use App\Enums\CashRegisterStatus;
use App\Enums\PaymentMethod;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashRegisterServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CashRegisterService $service;
    protected OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CashRegisterService::class);
        $this->orderService = app(OrderService::class);
    }

    public function test_open_shift_creates_opening_movement_and_prevents_duplicate_open_shift(): void
    {
        $cashier = User::factory()->create(['name' => 'Sasha Volkov']);

        $register = $this->service->openShift('TERMINAL-01', 300000, $cashier, 'Modal pagi');

        $this->assertEquals(CashRegisterStatus::OPEN, $register->status);
        $this->assertSame(300000, $register->opening_cash);
        $this->assertSame(300000, $register->expected_cash);
        $this->assertSame('Sasha Volkov', $register->cashier_name);
        $this->assertDatabaseHas('cash_movements', [
            'cash_register_id' => $register->id,
            'type' => CashMovementType::OPENING->value,
            'amount' => 300000,
            'balance_before' => 0,
            'balance_after' => 300000,
        ]);

        $this->expectException(DomainException::class);
        $this->service->openShift('TERMINAL-01', 100000, $cashier);
    }

    public function test_cash_in_and_cash_out_update_expected_cash_and_guard_against_negative_balance(): void
    {
        $register = $this->service->openShift('TERMINAL-01', 200000);

        $inMovement = $this->service->recordMovement(
            $register,
            CashMovementType::CASH_IN,
            50000,
            'Tambah uang receh'
        );

        $this->assertSame(200000, $inMovement->balance_before);
        $this->assertSame(250000, $inMovement->balance_after);

        $outMovement = $this->service->recordMovement(
            $register,
            CashMovementType::CASH_OUT,
            35000,
            'Beli es batu darurat'
        );

        $this->assertSame(-35000, $outMovement->amount);
        $this->assertSame(250000, $outMovement->balance_before);
        $this->assertSame(215000, $outMovement->balance_after);
        $this->assertSame(215000, $register->fresh()->expected_cash);

        $this->expectException(DomainException::class);
        $this->service->recordMovement($register, CashMovementType::CASH_OUT, 500000, 'Overdraw');
    }

    public function test_cash_order_credits_drawer_idempotently_while_midtrans_order_does_not(): void
    {
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'KOP-01',
            'name' => 'Es Kopi Susu',
            'cost_price' => 8000,
            'selling_price' => 25000,
            'stock' => 20,
            'minimum_stock' => 5,
            'unit' => 'cup',
            'is_active' => true,
        ]);

        $register = $this->service->openShift('TERMINAL-01', 200000);

        // Cash order should increase expected_cash by total_amount (50,000 + 5,000 tax)
        $cashOrder = $this->orderService->createOrder(
            cartItems: [['product_id' => $product->id, 'quantity' => 2]],
            method: PaymentMethod::CASH,
            taxAmount: 5000,
            cashRegisterId: $register->id
        );

        $this->assertSame($register->id, $cashOrder->cash_register_id);
        $this->assertSame(255000, $register->fresh()->expected_cash);

        // Duplicate call to recordCashSale must be idempotent
        $duplicate = $this->service->recordCashSale($register->fresh(), $cashOrder);
        $this->assertNull($duplicate);
        $this->assertSame(255000, $register->fresh()->expected_cash);
        $this->assertSame(1, CashMovement::where('type', CashMovementType::SALE_CASH)->count());

        // Midtrans Snap order links to shift without altering drawer cash
        config()->set('midtrans.server_key', '');
        $snapOrder = $this->orderService->createOrder(
            cartItems: [['product_id' => $product->id, 'quantity' => 1]],
            method: PaymentMethod::MIDTRANS_SNAP,
            cashRegisterId: $register->id
        );

        $this->orderService->settlePaymentFromWebhook(
            orderNumber: $snapOrder->order_number,
            providerTransactionId: 'TRX-TEST-001',
            paymentType: 'qris'
        );

        $this->assertSame(255000, $register->fresh()->expected_cash);

        $summary = $this->service->getShiftSummary($register->fresh());
        $this->assertSame(55000, $summary['cash_sales_total']);
        $this->assertSame(1, $summary['cash_sales_count']);
        $this->assertSame(25000, $summary['midtrans_sales_total']);
        $this->assertSame(1, $summary['midtrans_sales_count']);
        $this->assertSame(80000, $summary['gross_sales_total']);
    }

    public function test_close_shift_calculates_signed_difference_and_blocks_further_movements(): void
    {
        $register = $this->service->openShift('TERMINAL-01', 100000);
        $this->service->recordMovement($register, CashMovementType::CASH_IN, 50000, 'Top up');

        $closed = $this->service->closeShift($register, 145000, 'Kurang Rp 5.000');

        $this->assertEquals(CashRegisterStatus::CLOSED, $closed->status);
        $this->assertSame(150000, $closed->expected_cash);
        $this->assertSame(145000, $closed->actual_cash);
        $this->assertSame(-5000, $closed->difference);
        $this->assertNotNull($closed->closed_at);

        $this->expectException(DomainException::class);
        $this->service->recordMovement($closed, CashMovementType::CASH_IN, 10000, 'Late entry');
    }
}

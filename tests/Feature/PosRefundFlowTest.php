<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\PosTerminal;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\CashRegisterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosRefundFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee', 'is_active' => true]);
        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => 'KOP-RFD',
            'name' => 'Flat White',
            'cost_price' => 8000,
            'selling_price' => 30000,
            'stock' => 10,
            'minimum_stock' => 2,
            'unit' => 'cup',
            'is_active' => true,
        ]);

        app(CashRegisterService::class)->openShift('TERMINAL-01', 200000);
    }

    public function test_cashier_can_lookup_order_and_process_partial_then_full_refund(): void
    {
        $component = Livewire::test(PosTerminal::class)
            ->set('enableTax', false)
            ->call('addToCart', $this->product->id)
            ->call('addToCart', $this->product->id) // 2 x 30,000 = 60,000
            ->call('openCheckoutModal')
            ->set('cashTendered', 60000)
            ->call('processCashPayment')
            ->call('closeReceiptModal');

        $order = Order::with('items')->first();
        $item = $order->items->first();
        $this->assertSame(8, $this->product->fresh()->stock);

        // Open Order History modal and select order
        $component
            ->call('openOrderHistoryModal')
            ->assertSet('showOrderHistoryModal', true)
            ->call('selectOrderForRefund', $order->id)
            ->assertSet('selectedRefundOrderId', $order->id)
            ->assertSet('refundAmountInput', 60000);

        // Partial refund: decrement 1 unit so quantity = 1 (30,000)
        $component
            ->call('decrementRefundQty', $item->id)
            ->assertSet('refundAmountInput', 30000)
            ->set('refundReasonInput', '1 cup salah ukuran')
            ->call('processOrderRefund')
            ->assertSet('refundModalError', null)
            ->assertSet('selectedRefundOrderId', null);

        $this->assertSame(OrderStatus::PARTIALLY_REFUNDED, $order->fresh()->status);
        $this->assertSame(PaymentStatus::SETTLEMENT, $order->latestPayment->fresh()->status);
        $this->assertSame(9, $this->product->fresh()->stock);
        $this->assertSame(230000, app(CashRegisterService::class)->getActiveShift()->expected_cash);

        // Refund remaining 1 item (30,000)
        $component
            ->call('selectOrderForRefund', $order->id)
            ->assertSet('refundAmountInput', 30000)
            ->set('refundReasonInput', 'Pelanggan batal sisa')
            ->call('processOrderRefund')
            ->assertSet('refundModalError', null);

        $this->assertSame(OrderStatus::REFUNDED, $order->fresh()->status);
        $this->assertSame(PaymentStatus::REFUNDED, $order->latestPayment->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(200000, app(CashRegisterService::class)->getActiveShift()->expected_cash);
    }
}

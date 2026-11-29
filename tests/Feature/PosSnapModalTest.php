<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\PosTerminal;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\CashRegisterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosSnapModalTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('midtrans.server_key', '');
        config()->set('midtrans.client_key', '');

        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee', 'is_active' => true]);
        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => 'KOP-SNAP',
            'name' => 'Cold Brew',
            'cost_price' => 9000,
            'selling_price' => 28000,
            'stock' => 10,
            'minimum_stock' => 2,
            'unit' => 'bottle',
            'is_active' => true,
        ]);

        app(CashRegisterService::class)->openShift('TERMINAL-01', 200000);
    }

    public function test_snap_waiting_modal_polling_and_buttons_work_cleanly(): void
    {
        $component = Livewire::test(PosTerminal::class)
            ->call('addToCart', $this->product->id)
            ->call('processMidtransPayment')
            ->assertSet('showSnapWaitingModal', true)
            ->assertSet('showCheckoutModal', false);

        // Regression test: polling while PENDING_PAYMENT must not crash on OrderStatus::EXPIRED
        $component->call('checkPendingPaymentStatus')
            ->assertSet('showSnapWaitingModal', true);

        // "Buka Simulator" opens simulator modal
        $component->call('showSnapSimulator')
            ->assertSet('showSnapSimulatorModal', true);

        // "Simulasikan Sukses (QRIS)" settles order, deducts stock, and closes modals
        $component->call('simulateSnapSettlement')
            ->assertSet('showSnapWaitingModal', false)
            ->assertSet('showSnapSimulatorModal', false)
            ->assertSet('showReceiptModal', true);

        $this->assertSame(9, $this->product->fresh()->stock);
        $this->assertSame(OrderStatus::PAID, Order::first()->status);
    }

    public function test_cancel_pending_order_closes_waiting_modal_and_cancels_order(): void
    {
        $component = Livewire::test(PosTerminal::class)
            ->call('addToCart', $this->product->id)
            ->call('processMidtransPayment')
            ->assertSet('showSnapWaitingModal', true);

        $orderNumber = $component->get('pendingOrderNumber');

        $component->call('cancelPendingOrder')
            ->assertSet('showSnapWaitingModal', false)
            ->assertSet('showSnapSimulatorModal', false)
            ->assertSet('pendingOrderNumber', null);

        $this->assertSame(
            OrderStatus::CANCELLED,
            Order::where('order_number', $orderNumber)->first()->status
        );
    }
}

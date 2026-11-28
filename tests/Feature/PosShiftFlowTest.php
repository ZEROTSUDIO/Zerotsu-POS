<?php

namespace Tests\Feature;

use App\Enums\CashMovementType;
use App\Enums\CashRegisterStatus;
use App\Livewire\PosTerminal;
use App\Models\CashRegister;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosShiftFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee', 'is_active' => true]);
        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => 'KOP-101',
            'name' => 'Americano',
            'cost_price' => 7000,
            'selling_price' => 20000,
            'stock' => 15,
            'minimum_stock' => 3,
            'unit' => 'cup',
            'is_active' => true,
        ]);
    }

    public function test_pos_prompts_open_shift_and_blocks_checkout_when_no_shift_is_open(): void
    {
        Livewire::test(PosTerminal::class)
            ->assertSet('activeShiftId', null)
            ->assertSet('showOpenShiftModal', true)
            ->call('addToCart', $this->product->id)
            ->call('openCheckoutModal')
            ->assertSet('showCheckoutModal', false)
            ->assertSet('showOpenShiftModal', true);
    }

    public function test_cashier_can_open_shift_record_cash_movements_and_settle_cash_order(): void
    {
        $component = Livewire::test(PosTerminal::class)
            ->set('openingCashInput', 300000)
            ->set('openingNotesInput', 'Shift pagi')
            ->call('openShift')
            ->assertSet('showOpenShiftModal', false);

        $register = CashRegister::first();
        $this->assertNotNull($register);
        $this->assertEquals(CashRegisterStatus::OPEN, $register->status);
        $component->assertSet('activeShiftId', $register->id);

        // Add product (20,000 + 10% PB1 = 22,000) and pay cash
        $component
            ->call('addToCart', $this->product->id)
            ->call('openCheckoutModal')
            ->assertSet('showCheckoutModal', true)
            ->set('cashTendered', 50000)
            ->call('processCashPayment')
            ->assertSet('showCheckoutModal', false)
            ->assertSet('showReceiptModal', true);

        $this->assertSame(322000, $register->fresh()->expected_cash);

        // Record Cash Out & Cash In via Cash Drawer
        $component
            ->call('openShiftModalOrDrawer')
            ->assertSet('showShiftDrawerModal', true)
            ->set('cashMovementType', 'cash_out')
            ->set('cashMovementAmount', 22000)
            ->set('cashMovementNote', 'Beli es batu')
            ->call('recordCashMovement')
            ->assertSet('shiftModalError', null)
            ->set('cashMovementType', 'cash_in')
            ->set('cashMovementAmount', 50000)
            ->set('cashMovementNote', 'Tambah receh')
            ->call('recordCashMovement')
            ->assertSet('shiftModalError', null);

        $this->assertSame(350000, $register->fresh()->expected_cash);
        $this->assertDatabaseHas('cash_movements', [
            'cash_register_id' => $register->id,
            'type' => CashMovementType::CASH_OUT->value,
            'amount' => -22000,
        ]);

        // Close shift with physical count and verify Z-Report & HUD reset
        $component
            ->call('openCloseShiftModal')
            ->assertSet('showShiftDrawerModal', false)
            ->assertSet('showCloseShiftModal', true)
            ->assertSet('actualCashInput', 350000)
            ->set('actualCashInput', 345000)
            ->set('closingNotesInput', 'Kurang Rp 5.000')
            ->call('closeShift')
            ->assertSet('showCloseShiftModal', false)
            ->assertSet('showShiftReportModal', true)
            ->assertSet('activeShiftId', null)
            ->assertDispatched('shift-state-updated', isOpen: false, shiftCode: 'NO SHIFT');

        $closed = $register->fresh();
        $this->assertEquals(CashRegisterStatus::CLOSED, $closed->status);
        $this->assertSame(345000, $closed->actual_cash);
        $this->assertSame(-5000, $closed->difference);
        $this->assertSame(-5000, $component->get('closedShiftReportData.difference'));
        $this->assertSame(22000, $component->get('closedShiftReportData.cash_sales_total'));
    }
}

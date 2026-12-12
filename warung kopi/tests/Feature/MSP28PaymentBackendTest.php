<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MSP28PaymentBackendTest extends TestCase
{
    private User $cashier;
    private Menu $coffee;
    private Menu $tea;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null, 'database.connections.sqlite.foreign_key_constraints' => true]);
        DB::purge('sqlite');
        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]));
        $this->cashier = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $category = Category::create(['name' => 'Minuman']);
        $this->coffee = Menu::create(['category_id' => $category->id, 'name' => 'Kopi', 'price' => '12500.50', 'is_available' => true]);
        $this->tea = Menu::create(['category_id' => $category->id, 'name' => 'Teh', 'price' => '7500.00', 'is_available' => true]);
    }

    private function order(): Order
    {
        $id = $this->actingAs($this->cashier)->postJson('/internal-api/orders', ['order_type' => 'take_away', 'items' => [
            ['menu_id' => $this->coffee->id, 'quantity' => 2],
            ['menu_id' => $this->tea->id, 'quantity' => 3],
        ]])->assertCreated()->json('data.id');
        return Order::findOrFail($id);
    }

    public function test_preview_process_and_receipt_use_saved_prices_and_calculate_change(): void
    {
        $order = $this->order();
        $this->coffee->update(['price' => '99999.00']);
        $order->update(['total_amount' => '1.00']);
        $order->items()->first()->update(['subtotal' => '1.00']);
        $this->getJson("/internal-api/orders/{$order->id}/payment")->assertOk()
            ->assertJsonPath('data.total_amount', '47501.00')->assertJsonPath('data.items.0.subtotal', '25001.00');
        $this->assertSame('1.00', $order->fresh()->total_amount); // preview is read-only
        $this->postJson("/internal-api/orders/{$order->id}/payment", [
            'amount_received' => '50000.00', 'total_amount' => '1.00', 'cashier_id' => 999,
        ])->assertCreated()->assertJsonPath('data.cashier_id', $this->cashier->id)
            ->assertJsonPath('data.method', 'tunai')->assertJsonPath('data.total_amount', '47501.00')
            ->assertJsonPath('data.amount_received', '50000.00')->assertJsonPath('data.change_amount', '2499.00')
            ->assertJsonPath('data.tax_amount', '0.00')->assertJsonPath('data.order.payment_status', 'lunas')
            ->assertJsonPath('data.order.items.0.unit_price', '12500.50');
        $this->assertSame('47501.00', $order->fresh()->total_amount);
        $this->getJson("/internal-api/orders/{$order->id}/receipt")->assertOk()
            ->assertJsonPath('data.order.order_number', $order->order_number)
            ->assertJsonPath('data.order.items.0.menu.name', 'Kopi')
            ->assertJsonPath('data.order.items.0.subtotal', '25001.00')
            ->assertJsonPath('data.total_amount', '47501.00')->assertJsonPath('data.change_amount', '2499.00')
            ->assertJsonPath('data.cashier.name', $this->cashier->name);
        $this->assertSame(1, Payment::count());
    }

    public function test_exact_small_decimal_amount_is_calculated_without_float_error(): void
    {
        $this->coffee->update(['price' => '0.10']);
        $this->tea->update(['price' => '0.20']);
        $id = $this->actingAs($this->cashier)->postJson('/internal-api/orders', ['order_type' => 'take_away', 'items' => [
            ['menu_id' => $this->coffee->id, 'quantity' => 3], ['menu_id' => $this->tea->id, 'quantity' => 1],
        ]])->assertCreated()->json('data.id');
        $this->postJson("/internal-api/orders/$id/payment", ['amount_received' => '0.50'])
            ->assertCreated()->assertJsonPath('data.total_amount', '0.50')->assertJsonPath('data.change_amount', '0.00');
    }

    public function test_rejects_invalid_insufficient_and_unsupported_payment_without_writing(): void
    {
        $order = $this->order();
        foreach (['-1', '1e5', '10.001', '10000000000.00', 'abc', '', '47500.99'] as $value) {
            $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => $value])
                ->assertUnprocessable()->assertJsonValidationErrors('amount_received');
        }
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000', 'method' => 'qris'])
            ->assertUnprocessable()->assertJsonValidationErrors('method');
        $this->assertSame(0, Payment::count());
        $this->assertSame('belum_dibayar', $order->fresh()->payment_status);
    }

    public function test_duplicate_cancelled_empty_and_missing_orders_are_rejected(): void
    {
        $order = $this->order();
        $this->getJson("/internal-api/orders/{$order->id}/receipt")->assertNotFound();
        $order->update(['status' => 'dibatalkan']);
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertUnprocessable();
        $order->update(['status' => 'menunggu']);
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertCreated();
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertUnprocessable();
        $this->postJson('/internal-api/orders/999999/payment', ['amount_received' => '50000'])->assertNotFound();
        $empty = Order::create(['order_number' => 'ORD-EMPTY', 'created_by' => $this->cashier->id, 'ordered_at' => now()]);
        $this->postJson("/internal-api/orders/{$empty->id}/payment", ['amount_received' => '0'])->assertUnprocessable();
        $this->assertSame(1, Payment::count());
    }

    public function test_endpoints_require_active_cashier(): void
    {
        $order = $this->order();
        auth()->logout();
        $this->getJson("/internal-api/orders/{$order->id}/payment")->assertUnauthorized();
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertUnauthorized();
        $this->getJson("/internal-api/orders/{$order->id}/receipt")->assertUnauthorized();
        $waiter = User::factory()->create(['role' => 'waiter', 'is_active' => true]);
        $this->actingAs($waiter)->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertForbidden();
        $inactive = User::factory()->create(['role' => 'kasir', 'is_active' => false]);
        $this->actingAs($inactive)->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertRedirect('/login');
        $this->assertSame(0, Payment::count());
    }

    public function test_overflow_and_invalid_saved_item_quantity_are_rejected(): void
    {
        $order = $this->order();
        $item = $order->items()->first();
        $item->update(['unit_price' => '9999999999.99', 'quantity' => 2]);
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '9999999999.99'])->assertUnprocessable();
        $item->update(['unit_price' => '1.00', 'quantity' => 0]);
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertUnprocessable();
        $this->assertSame(0, Payment::count());
        $this->assertSame('belum_dibayar', $order->fresh()->payment_status);
    }

    public function test_receipt_remains_readable_when_menu_is_soft_deleted(): void
    {
        $order = $this->order();
        $this->postJson("/internal-api/orders/{$order->id}/payment", ['amount_received' => '50000'])->assertCreated();
        $this->coffee->delete();
        $this->getJson("/internal-api/orders/{$order->id}/receipt")->assertOk()
            ->assertJsonPath('data.order.items.0.menu.name', 'Kopi');
    }

    public function test_database_failure_rolls_back_payment_and_order_changes(): void
    {
        $order = $this->order();
        $order->update(['total_amount' => '1.00']);
        $order->items()->first()->update(['subtotal' => '1.00']);
        Order::updating(function () { throw new \RuntimeException('Simulated failure'); });
        try {
            app(PaymentService::class)->process($order, $this->cashier, '50000');
            $this->fail('Expected failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated failure', $e->getMessage());
        } finally {
            Order::flushEventListeners();
        }
        $this->assertSame(0, Payment::count());
        $this->assertSame('belum_dibayar', $order->fresh()->payment_status);
        $this->assertSame('1.00', $order->fresh()->total_amount);
        $this->assertSame('1.00', $order->items()->first()->subtotal);
    }
}

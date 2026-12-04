<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class MSP27PaymentDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never run these migrations against the application's configured database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null, 'database.connections.sqlite.foreign_key_constraints' => true]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
    }

    private function makeOrder(User $user, string $number = 'ORD-001'): Order
    {
        return Order::create([
            'order_number' => $number,
            'created_by' => $user->id,
            'total_amount' => '12500.50',
            'ordered_at' => now(),
        ]);
    }

    private function attributes(Order $order, User $cashier, string $number = 'TRX-001'): array
    {
        return [
            'order_id' => $order->id,
            'cashier_id' => $cashier->id,
            'transaction_number' => $number,
            'subtotal' => '12500.50',
            'total_amount' => '12500.50',
            'amount_received' => '15000.00',
            'change_amount' => '2499.50',
        ];
    }

    public function test_payment_is_saved_and_related_to_order_and_cashier(): void
    {
        $this->assertTrue(Schema::hasTable('payments'));
        $cashier = User::factory()->create();
        $order = $this->makeOrder($cashier);
        $payment = Payment::create($this->attributes($order, $cashier));
        $payment = $payment->fresh();

        $this->assertSame('12500.50', $payment->total_amount);
        $this->assertSame('0.00', $payment->tax_rate);
        $this->assertSame('tunai', $payment->method);
        $this->assertSame('lunas', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame($order->id, $payment->order->id);
        $this->assertSame($cashier->id, $payment->cashier->id);
        $this->assertSame($payment->id, $order->payment->id);
        $this->assertSame($payment->id, $cashier->payments()->firstOrFail()->id);
    }

    public function test_order_can_have_only_one_payment(): void
    {
        $cashier = User::factory()->create();
        $order = $this->makeOrder($cashier);
        Payment::create($this->attributes($order, $cashier));
        $this->expectException(QueryException::class);
        Payment::create($this->attributes($order, $cashier, 'TRX-002'));
    }

    public function test_transaction_number_is_unique(): void
    {
        $cashier = User::factory()->create();
        $first = $this->makeOrder($cashier);
        $second = $this->makeOrder($cashier, 'ORD-002');
        Payment::create($this->attributes($first, $cashier));
        $this->expectException(QueryException::class);
        Payment::create($this->attributes($second, $cashier));
    }

    public function test_payment_requires_existing_order_and_cashier(): void
    {
        $cashier = User::factory()->create();
        $order = $this->makeOrder($cashier);
        $attributes = $this->attributes($order, $cashier);
        $attributes['order_id'] = 99999;
        $this->expectException(QueryException::class);
        Payment::create($attributes);
    }

    public function test_payment_requires_an_existing_cashier(): void
    {
        $cashier = User::factory()->create();
        $order = $this->makeOrder($cashier);
        $attributes = $this->attributes($order, $cashier);
        $attributes['cashier_id'] = 99999;
        $this->expectException(QueryException::class);
        Payment::create($attributes);
    }

    public function test_cashier_with_payment_cannot_be_deleted(): void
    {
        $creator = User::factory()->create();
        $cashier = User::factory()->create();
        $order = $this->makeOrder($creator);
        Payment::create($this->attributes($order, $cashier));
        $this->expectException(QueryException::class);
        $cashier->delete();
    }

    public function test_paid_order_cannot_be_deleted(): void
    {
        $cashier = User::factory()->create();
        $order = $this->makeOrder($cashier);
        Payment::create($this->attributes($order, $cashier));
        $this->expectException(QueryException::class);
        $order->delete();
    }
}

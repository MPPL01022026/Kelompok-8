<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private OrderService $orders) {}

    public function process(Order $order, User $cashier, string $amountReceived): Payment
    {
        // Validation also lives here so direct callers cannot bypass the HTTP rules.
        if (PHP_INT_SIZE < 8 || ! preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/D', $amountReceived)) {
            throw ValidationException::withMessages(['amount_received' => 'Nominal pembayaran tidak valid.']);
        }

        return DB::transaction(function () use ($order, $cashier, $amountReceived) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            if ($order->status === 'dibatalkan') {
                throw ValidationException::withMessages(['order' => 'Pesanan yang dibatalkan tidak dapat dibayar.']);
            }
            if ($order->payment_status !== 'belum_dibayar' || $order->payment()->exists()) {
                throw ValidationException::withMessages(['order' => 'Pesanan sudah memiliki pembayaran atau tidak dapat dibayar.']);
            }
            // Lock item snapshots while calculating and recording the payment.
            $order->setRelation('items', $order->items()->lockForUpdate()->get());
            $calculation = $this->orders->calculate($order);
            $received = $this->toCents($amountReceived);
            $total = $this->toCents($calculation['total']);
            if ($received < $total) {
                throw ValidationException::withMessages(['amount_received' => 'Uang diterima kurang dari total pembayaran.']);
            }

            foreach ($order->items as $item) {
                $item->update(['subtotal' => $calculation['subtotals'][$item->id]]);
            }
            $payment = $order->payment()->create([
                'cashier_id' => $cashier->getKey(),
                'transaction_number' => 'TRX-'.Str::upper(Str::random(20)),
                'method' => 'tunai',
                'subtotal' => $calculation['total'],
                'tax_rate' => '0.00',
                'tax_amount' => '0.00',
                'total_amount' => $calculation['total'],
                'amount_received' => $this->toDecimal($received),
                'change_amount' => $this->toDecimal($received - $total),
                'status' => 'lunas',
                'paid_at' => now(),
            ]);
            $order->update(['total_amount' => $calculation['total'], 'payment_status' => 'lunas']);

            return $payment;
        }, 3);
    }

    private function toCents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function toDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}

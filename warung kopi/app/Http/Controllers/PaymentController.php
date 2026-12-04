<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /** Preview the authoritative total without persisting any changes. */
    public function show(Order $order, OrderService $orders): JsonResponse
    {
        $order->load(['items.menu', 'diningTable', 'payment']);
        $calculation = $orders->calculate($order);
        foreach ($order->items as $item) {
            $item->subtotal = $calculation['subtotals'][$item->id];
        }
        $order->total_amount = $calculation['total'];

        return response()->json(['data' => $order]);
    }

    public function process(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'amount_received' => ['required', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/D'],
            'method' => ['sometimes', 'required', Rule::in(['tunai'])],
        ]);
        $payment = $payments->process($order, $request->user(), (string) $data['amount_received']);
        $payment->load(['order.items.menu', 'order.diningTable', 'cashier:id,name']);

        return response()->json(['message' => 'Pembayaran berhasil dicatat.', 'data' => $payment], 201);
    }

    public function receipt(Order $order): JsonResponse
    {
        $payment = $order->payment()->with(['order.items.menu', 'order.diningTable', 'cashier:id,name'])->firstOrFail();

        return response()->json(['data' => $payment]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function create(): JsonResponse
    {
        // Status meja diturunkan dari pesanannya, bukan disimpan terpisah.
        $occupied = Order::occupiedTableIds();
        $tables = DiningTable::where('is_active', true)->orderBy('number')->get(['id', 'number'])
            ->map(fn (DiningTable $table) => [
                'id' => $table->id,
                'number' => $table->number,
                'is_occupied' => in_array($table->id, $occupied, true),
            ])->values();

        return response()->json(['data' => [
            'menus' => Menu::with('category:id,name')->where('is_available', true)->orderBy('name')->get(['id', 'category_id', 'name', 'price', 'is_available', 'image_path']),
            'dining_tables' => $tables,
        ]]);
    }

    public function store(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'order_type' => ['nullable', Rule::in(['dine_in', 'take_away'])],
            // Makan di tempat wajib memilih meja; bawa pulang tanpa meja.
            'dining_table_id' => ['required_unless:order_type,take_away', 'nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*.menu_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:65535'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);
        $order = $orders->create($data, $request->user());

        return response()->json(['message' => 'Pesanan berhasil dicatat.', 'data' => $order], 201);
    }

    /** Daftar pesanan yang masih bisa dibayar, untuk pemilih di halaman pembayaran. */
    public function unpaid(): JsonResponse
    {
        $orders = Order::query()
            ->with('diningTable:id,number')
            ->withCount('items')
            ->where('payment_status', '!=', 'lunas')
            ->where('status', '!=', 'dibatalkan')
            ->latest('ordered_at')
            ->latest('id')
            ->limit(50)
            ->get(['id', 'order_number', 'dining_table_id', 'order_type', 'status', 'payment_status', 'total_amount', 'ordered_at']);

        return response()->json(['data' => $orders]);
    }

    /** MSP-30: daftar pesanan untuk halaman pantau status, dapat difilter per status. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'diproses', 'selesai', 'dibatalkan'])],
        ]);

        $orders = Order::query()
            ->with(['diningTable:id,number', 'items.menu:id,name', 'creator:id,name'])
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('ordered_at')
            ->latest('id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $orders]);
    }

    /**
     * MSP-30: ubah status proses pesanan.
     * Transisi sah: menunggu -> diproses -> selesai, dan menunggu/diproses -> dibatalkan.
     * Pesanan yang sudah lunas tidak dapat dibatalkan.
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'diproses', 'selesai', 'dibatalkan'])],
        ]);

        $order = DB::transaction(function () use ($order, $data) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $tujuan = $data['status'];
            $sah = [
                'menunggu' => ['diproses', 'dibatalkan'],
                'diproses' => ['selesai', 'dibatalkan'],
                'selesai' => [],
                'dibatalkan' => [],
            ];

            if (! in_array($tujuan, $sah[$order->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan berstatus {$order->status} tidak dapat diubah menjadi {$tujuan}.",
                ]);
            }
            if ($tujuan === 'dibatalkan' && $order->payment_status === 'lunas') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang sudah lunas tidak dapat dibatalkan.',
                ]);
            }

            $order->update(['status' => $tujuan]);

            return $order;
        });

        $order->load(['diningTable:id,number', 'items.menu:id,name', 'creator:id,name']);

        return response()->json([
            'message' => "Status pesanan {$order->order_number} diubah menjadi {$order->status}.",
            'data' => $order,
        ]);
    }
}

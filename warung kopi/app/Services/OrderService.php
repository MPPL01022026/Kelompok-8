<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Creates an order atomically; prices and user identity are taken from server data. */
class OrderService
{
    private const MAX_CENTS = 999_999_999_999; // DECIMAL(12,2)

    public function create(array $data, User $user): Order
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException('Perhitungan nominal memerlukan PHP 64-bit.');
        }

        return DB::transaction(function () use ($data, $user) {
            if (! empty($data['dining_table_id'])) {
                $table = DiningTable::whereKey($data['dining_table_id'])->where('is_active', true)->lockForUpdate()->first();
                if (! $table) {
                    throw ValidationException::withMessages(['dining_table_id' => 'Meja tidak tersedia.']);
                }

                // Meja dianggap terisi selama ada pesanan makan di tempat yang
                // belum lunas dan tidak dibatalkan, apa pun status prosesnya.
                // Baris meja sudah dikunci, jadi dua kasir tidak bisa lolos bersamaan.
                $dineIn = ($data['order_type'] ?? 'dine_in') !== 'take_away';
                if ($dineIn && Order::query()->occupiesTable()->where('dining_table_id', $table->id)->exists()) {
                    throw ValidationException::withMessages([
                        'dining_table_id' => "Meja {$table->number} sedang dipakai pesanan yang belum lunas. Pilih meja lain atau selesaikan pembayarannya dahulu.",
                    ]);
                }
            }

            $ids = array_unique(array_map(fn ($item) => (int) $item['menu_id'], $data['items']));
            $menus = Menu::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $items = [];
            $total = 0;
            foreach ($data['items'] as $i => $item) {
                $menu = $menus->get((int) $item['menu_id']);
                if (! $menu || ! $menu->is_available) {
                    throw ValidationException::withMessages(["items.$i.menu_id" => 'Menu tidak tersedia.']);
                }
                $qty = (int) $item['quantity'];
                $price = $this->cents($menu->price);
                if ($price > intdiv(self::MAX_CENTS, $qty)) {
                    throw ValidationException::withMessages(["items.$i.quantity" => 'Subtotal melebihi batas penyimpanan.']);
                }
                $subtotal = $price * $qty;
                if ($total > self::MAX_CENTS - $subtotal) {
                    throw ValidationException::withMessages(['items' => 'Total melebihi batas penyimpanan.']);
                }
                $total += $subtotal;
                $items[] = [
                    'menu_id' => $menu->id,
                    'quantity' => $qty,
                    'unit_price' => $this->decimal($price),
                    'subtotal' => $this->decimal($subtotal),
                    'notes' => $item['notes'] ?? null,
                ];
            }

            $order = Order::create([
                'order_number' => $this->nextOrderNumber(),
                'dining_table_id' => $data['dining_table_id'] ?? null,
                'created_by' => $user->getKey(),
                'order_type' => $data['order_type'] ?? 'dine_in',
                'status' => 'menunggu',
                'payment_status' => 'belum_dibayar',
                'total_amount' => $this->decimal($total),
                'notes' => $data['notes'] ?? null,
                'ordered_at' => now(),
            ]);
            $order->items()->createMany($items);

            return $order->load(['items.menu', 'diningTable']);
        });
    }

    /**
     * Nomor pesanan yang bisa disebut kasir: ORD-YYYYMMDD-NNN, urut per hari.
     * Dipanggil di dalam transaksi; baris hari ini dikunci agar dua pesanan
     * bersamaan tidak mengambil nomor yang sama (kolomnya juga unik).
     */
    private function nextOrderNumber(): string
    {
        $prefix = 'ORD-'.now()->format('Ymd').'-';
        $terbesar = Order::query()
            ->where('order_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('order_number')
            ->map(fn (string $nomor) => (int) substr($nomor, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($terbesar + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Recalculate from the saved price snapshots, never from current menu prices or client totals. */
    public function calculate(Order $order): array
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException('Perhitungan nominal memerlukan PHP 64-bit.');
        }

        $items = $order->items;
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['order' => 'Pesanan tidak memiliki item.']);
        }

        $total = 0;
        $subtotals = [];
        foreach ($items as $item) {
            $quantity = $item->quantity;
            if ($quantity < 1 || $quantity > 65535) {
                throw ValidationException::withMessages(['order' => 'Jumlah item pesanan tidak valid.']);
            }
            $price = $this->cents($item->unit_price);
            if ($price > intdiv(self::MAX_CENTS, $quantity)) {
                throw ValidationException::withMessages(['order' => 'Subtotal melebihi batas penyimpanan.']);
            }
            $subtotal = $price * $quantity;
            if ($total > self::MAX_CENTS - $subtotal) {
                throw ValidationException::withMessages(['order' => 'Total melebihi batas penyimpanan.']);
            }
            $total += $subtotal;
            $subtotals[$item->id] = $this->decimal($subtotal);
        }

        return ['total' => $this->decimal($total), 'subtotals' => $subtotals];
    }

    private function cents(string $value): int
    {
        if (! preg_match('/\A(\d{1,10})(?:\.(\d{1,2}))?\z/D', $value, $m)) {
            throw ValidationException::withMessages(['items' => 'Harga menu tidak valid.']);
        }
        return ((int) $m[1] * 100) + (int) str_pad($m[2] ?? '', 2, '0');
    }

    private function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}

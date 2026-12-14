<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * MSP-32 (US-14): riwayat transaksi yang sudah lunas.
     * Filter rentang tanggal lewat ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD,
     * berdasarkan waktu pembayaran.
     */
    public function history(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $orders = Order::query()
            ->with(['diningTable:id,number', 'items.menu:id,name', 'payment:id,order_id,method,total_amount,amount_received,change_amount,paid_at', 'creator:id,name'])
            ->where('payment_status', 'lunas')
            ->whereHas('payment', function ($query) use ($data) {
                $query
                    ->when($data['dari'] ?? null, fn ($q, $dari) => $q->whereDate('paid_at', '>=', $dari))
                    ->when($data['sampai'] ?? null, fn ($q, $sampai) => $q->whereDate('paid_at', '<=', $sampai));
            })
            ->latest('ordered_at')
            ->latest('id')
            ->limit(200)
            ->get();

        return response()->json(['data' => $orders]);
    }

    /**
     * Ekspor CSV transaksi lunas pada satu tanggal, mengikuti tanggal laporan.
     * Pendapatan memakai total pesanan, bukan uang tunai yang diterima.
     * Pemisah titik koma dan BOM UTF-8 agar Excel membaca kolom dan huruf Indonesia dengan benar.
     */
    public function exportSalesCsv(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);
        $tanggal = Carbon::parse($data['tanggal'] ?? now())->toDateString();

        $bayar = Payment::query()
            ->with(['order.items.menu:id,name', 'order.diningTable:id,number', 'order.creator:id,name', 'cashier:id,name'])
            ->whereDate('paid_at', $tanggal)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $nama = 'laporan-penjualan-'.$tanggal.'.csv';

        return response()->streamDownload(function () use ($bayar) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");

            $tulis = fn (array $baris) => fputcsv($keluaran, $baris, ';', '"', '');
            $tulis(['Nomor pesanan', 'Tanggal bayar', 'Jam bayar', 'Meja', 'Kasir', 'Rincian item', 'Total', 'Tunai', 'Kembalian', 'Metode pembayaran']);

            foreach ($bayar as $pembayaran) {
                $pesanan = $pembayaran->order;
                $rincian = $pesanan->items
                    ->map(fn ($item) => sprintf('%s x%d', $item->menu?->name ?? 'Menu', $item->quantity))
                    ->implode(', ');

                $tulis([
                    $pesanan->order_number,
                    $pembayaran->paid_at?->format('Y-m-d') ?? '',
                    $pembayaran->paid_at?->format('H:i') ?? '',
                    $pesanan->diningTable ? 'Meja '.$pesanan->diningTable->number : 'Bawa pulang',
                    $pesanan->creator?->name ?? $pembayaran->cashier?->name ?? '-',
                    $rincian,
                    $this->angka($pembayaran->total_amount),
                    $this->angka($pembayaran->amount_received),
                    $this->angka($pembayaran->change_amount),
                    $pembayaran->method,
                ]);
            }

            // Ringkasan dibuat dari baris yang sama, jadi angkanya cocok dengan halaman laporan.
            $tulis([]);
            $tulis(['Total transaksi', $bayar->count()]);
            $tulis(['Total pendapatan', $this->angka($bayar->sum(fn (Payment $pembayaran) => (float) $pembayaran->total_amount))]);

            fclose($keluaran);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function angka(mixed $nilai): string
    {
        return number_format((float) $nilai, 2, ',', '');
    }

    /**
     * MSP-32 (US-15): ringkasan penjualan satu tanggal.
     * ?tanggal=YYYY-MM-DD, bawaan hari ini.
     */
    public function sales(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);
        $tanggal = Carbon::parse($data['tanggal'] ?? now())->toDateString();

        $ringkasan = DB::table('payments')
            ->whereDate('paid_at', $tanggal)
            ->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(total_amount), 0) as total_pendapatan')
            ->first();

        $terlaris = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('payments', 'payments.order_id', '=', 'orders.id')
            ->join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->whereDate('payments.paid_at', $tanggal)
            ->groupBy('menus.id', 'menus.name')
            ->selectRaw('menus.name as nama, SUM(order_items.quantity) as jumlah')
            ->orderByDesc('jumlah')
            ->limit(5)
            ->get();

        return response()->json(['data' => [
            'tanggal' => $tanggal,
            'total_transaksi' => (int) $ringkasan->total_transaksi,
            'total_pendapatan' => (float) $ringkasan->total_pendapatan,
            'menu_terlaris' => $terlaris,
        ]]);
    }
}

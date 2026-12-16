<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const HARI_TREN = 7;

    public function index(): View
    {
        $hariIni = today();
        $awal = $hariIni->copy()->subDays(self::HARI_TREN - 1);

        // Tren dan card pendapatan memakai sumber yang sama: pembayaran lunas
        // pada pesanan yang sudah lunas dan tidak dibatalkan.
        $pembayaran = Payment::query()
            ->where('payments.status', 'lunas')
            ->whereHas('order', fn ($query) => $query
                ->where('payment_status', 'lunas')
                ->where('status', '!=', 'dibatalkan'))
            ->whereBetween('paid_at', [$awal->copy()->startOfDay(), $hariIni->copy()->endOfDay()])
            ->get(['total_amount', 'paid_at']);

        $perHari = $pembayaran
            ->groupBy(fn (Payment $bayar) => $bayar->paid_at->toDateString())
            ->map(fn ($baris) => (float) $baris->sum(fn (Payment $bayar) => (float) $bayar->total_amount));

        $tren = [];
        for ($i = 0; $i < self::HARI_TREN; $i++) {
            $tanggal = $awal->copy()->addDays($i);
            $tren[] = [
                'tanggal' => $tanggal->toDateString(),
                'label' => $tanggal->locale('id')->translatedFormat('D').' '.$tanggal->format('d/m'),
                'nilai' => round($perHari->get($tanggal->toDateString(), 0.0), 2),
                'hari_ini' => $tanggal->isSameDay($hariIni),
            ];
        }

        $pendapatanHariIni = $tren[self::HARI_TREN - 1]['nilai'];
        $pendapatanKemarin = $tren[self::HARI_TREN - 2]['nilai'];
        $selisih = round($pendapatanHariIni - $pendapatanKemarin, 2);
        $persen = $pendapatanKemarin > 0
            ? abs($selisih) / $pendapatanKemarin * 100
            : ($selisih > 0 ? 100.0 : 0.0);

        [$skalaMaks, $langkah] = $this->skalaGrafik(max(array_column($tren, 'nilai')));

        return view('dashboard', [
            'pesananHariIni' => Order::query()->whereDate('ordered_at', today())->count(),
            'pesananAktif' => Order::query()->whereIn('status', ['menunggu', 'diproses'])->count(),
            'pendapatanHariIni' => $pendapatanHariIni,
            'menuTersedia' => Menu::query()->where('is_available', true)->count(),
            'pesananTerbaru' => Order::query()
                ->with('diningTable:id,number')
                ->withCount('items')
                ->latest('ordered_at')
                ->latest('id')
                ->limit(6)
                ->get(),
            'trenPenjualan' => $tren,
            'skalaTren' => ['maks' => $skalaMaks, 'langkah' => $langkah],
            'perbandingan' => [
                'hari_ini' => $pendapatanHariIni,
                'kemarin' => $pendapatanKemarin,
                'selisih' => $selisih,
                'persen' => $persen,
                'arah' => $selisih > 0 ? 'naik' : ($selisih < 0 ? 'turun' : 'tetap'),
            ],
        ]);
    }

    /**
     * Skala sumbu tegak dibulatkan ke langkah 1, 2, 5, atau 10 kali pangkat
     * sepuluh agar label rupiah bulat dan mudah dibaca.
     *
     * @return array{0: float, 1: float}
     */
    private function skalaGrafik(float $nilaiMaks): array
    {
        if ($nilaiMaks <= 0) {
            return [0.0, 0.0];
        }

        $kasar = $nilaiMaks / 4;
        $pangkat = 10 ** floor(log10($kasar));
        $pecahan = $kasar / $pangkat;
        // Pilih langkah terdekat (1, 2, 5, atau 10 kali pangkat sepuluh) agar
        // skala tidak melompat terlalu tinggi dari data tertinggi.
        if ($pecahan < sqrt(2)) {
            $faktor = 1;
        } elseif ($pecahan < sqrt(10)) {
            $faktor = 2;
        } elseif ($pecahan < sqrt(50)) {
            $faktor = 5;
        } else {
            $faktor = 10;
        }
        $langkah = $faktor * $pangkat;
        $maks = ceil(($nilaiMaks * 1.08) / $langkah) * $langkah;

        return [(float) $maks, (float) $langkah];
    }
}

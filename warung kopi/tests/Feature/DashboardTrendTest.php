<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DashboardTrendTest extends TestCase
{
    private User $kasir;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
        $this->kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Category::create(['name' => 'Kopi']);
        $this->menu = Menu::create([
            'category_id' => $kategori->id,
            'name' => 'Kopi Susu',
            'price' => '10000.00',
            'is_available' => true,
        ]);
    }

    private function pesanan(string $nomor, string $status = 'selesai', string $statusBayar = 'lunas'): Order
    {
        $pesanan = Order::create([
            'order_number' => $nomor,
            'created_by' => $this->kasir->id,
            'order_type' => 'take_away',
            'status' => $status,
            'payment_status' => $statusBayar,
            'total_amount' => '10000.00',
            'ordered_at' => now(),
        ]);
        $pesanan->items()->create([
            'menu_id' => $this->menu->id,
            'quantity' => 1,
            'unit_price' => '10000.00',
            'subtotal' => '10000.00',
        ]);

        return $pesanan;
    }

    private function bayar(Order $pesanan, string $total, ?string $paidAt, string $status = 'lunas'): void
    {
        Payment::create([
            'order_id' => $pesanan->id,
            'cashier_id' => $this->kasir->id,
            'transaction_number' => 'TRX-'.$pesanan->order_number,
            'method' => 'tunai',
            'subtotal' => $total,
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => $total,
            'amount_received' => $total,
            'change_amount' => '0.00',
            'status' => $status,
            'paid_at' => $paidAt,
        ]);
    }

    public function test_tren_hanya_menghitung_pesanan_lunas_dan_membandingkan_hari_ini_dengan_kemarin(): void
    {
        $hariIni = today();
        // Hari ini Rp 26.000, kemarin Rp 20.000, dua hari lalu Rp 10.000.
        $this->bayar($this->pesanan('ORD-TREN-1'), '26000.00', $hariIni->copy()->setTime(10, 0));
        $this->bayar($this->pesanan('ORD-TREN-2'), '20000.00', $hariIni->copy()->subDay()->setTime(11, 0));
        $this->bayar($this->pesanan('ORD-TREN-3'), '10000.00', $hariIni->copy()->subDays(2)->setTime(12, 0));

        // Pesanan belum lunas dan dibatalkan tidak boleh masuk pendapatan grafik.
        $belum = $this->pesanan('ORD-TREN-BELUM', 'menunggu', 'belum_dibayar');
        $this->bayar($belum, '99000.00', $hariIni->copy()->setTime(13, 0), 'belum_lunas');
        $batal = $this->pesanan('ORD-TREN-BATAL', 'dibatalkan', 'lunas');
        $this->bayar($batal, '88000.00', $hariIni->copy()->setTime(14, 0));

        $response = $this->actingAs($this->kasir)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Tren pendapatan')
            ->assertSee('7 hari terakhir')
            ->assertSee('Rp 26.000')
            ->assertSee('Rp 20.000')
            ->assertSee('+Rp 6.000')
            ->assertSee('Naik 30%')
            ->assertDontSee('Rp 99.000')
            ->assertDontSee('Rp 88.000');

        $tren = collect($response->viewData('trenPenjualan'))->keyBy('tanggal');
        $this->assertCount(7, $tren);
        $this->assertSame(26000.0, $tren[$hariIni->toDateString()]['nilai']);
        $this->assertSame(20000.0, $tren[$hariIni->copy()->subDay()->toDateString()]['nilai']);
        $this->assertSame(10000.0, $tren[$hariIni->copy()->subDays(2)->toDateString()]['nilai']);
        $this->assertTrue($tren[$hariIni->toDateString()]['hari_ini']);

        $perbandingan = $response->viewData('perbandingan');
        $this->assertEquals(26000.0, $perbandingan['hari_ini']);
        $this->assertEquals(20000.0, $perbandingan['kemarin']);
        $this->assertEquals(6000.0, $perbandingan['selisih']);
        $this->assertEqualsWithDelta(30.0, $perbandingan['persen'], 0.001);
        $this->assertSame('naik', $perbandingan['arah']);

        $response->assertSee('Pendapatan harian')
            ->assertSee('Garis tren')
            ->assertDontSee('Rata-rata 7 hari')
            ->assertDontSee('Rata-rata Rp 8.000');
    }

    public function test_garis_tren_menghubungkan_tujuh_titik_termasuk_hari_nol(): void
    {
        $hariIni = today();
        // 0 + 0 + 77.000 + 76.000 + 212.000 + 0 + 38.000.
        $this->bayar($this->pesanan('ORD-GARIS-77'), '77000.00', $hariIni->copy()->subDays(4)->setTime(9, 0));
        $this->bayar($this->pesanan('ORD-GARIS-76'), '76000.00', $hariIni->copy()->subDays(3)->setTime(9, 0));
        $this->bayar($this->pesanan('ORD-GARIS-212'), '212000.00', $hariIni->copy()->subDays(2)->setTime(9, 0));
        $this->bayar($this->pesanan('ORD-GARIS-38'), '38000.00', $hariIni->copy()->setTime(9, 0));

        $response = $this->actingAs($this->kasir)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Pendapatan harian')
            ->assertSee('Garis tren')
            ->assertSee('trend-line-path', false)
            ->assertDontSee('Rata-rata 7 hari')
            ->assertDontSee('Rata-rata Rp');

        $html = $response->getContent();
        $this->assertSame(6, substr_count($html, 'class="trend-line-dot"'));
        $this->assertSame(1, substr_count($html, 'class="trend-line-dot is-today"'));
        // Label yang dilewati garis naik digeser ke samping, bukan ditimpa.
        $this->assertStringContainsString('trend-value is-plain is-left', $html);
        // Hari ini Rp 38.000 dari skala Rp 250.000 = 15,2% tinggi grafik.
        $this->assertStringContainsString('bottom: 15.2000%', $html);
        // Hari nol tepat di garis dasar.
        $this->assertStringContainsString('bottom: 0.0000%', $html);
        // 212.000 / 250.000 = 84,8% -> koordinat y SVG = 15,2.
        $this->assertStringContainsString('15.200', $html);
    }

    public function test_garis_tren_dan_legendanya_tersembunyi_bila_semua_hari_nol(): void
    {
        $response = $this->actingAs($this->kasir)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Belum ada penjualan lunas')
            ->assertDontSee('Garis tren')
            ->assertDontSee('trend-line');
    }

    public function test_tren_menunjukkan_penurunan_dengan_selisih_negatif(): void
    {
        $hariIni = today();
        $this->bayar($this->pesanan('ORD-TURUN-1'), '10000.00', $hariIni->copy()->setTime(9, 0));
        $this->bayar($this->pesanan('ORD-TURUN-2'), '40000.00', $hariIni->copy()->subDay()->setTime(9, 0));

        $this->actingAs($this->kasir)->get('/dashboard')
            ->assertOk()
            ->assertSee('-Rp 30.000')
            ->assertSee('Turun 75%');
    }

    public function test_perbandingan_tidak_menulis_naik_100_persen_bila_kemarin_nol(): void
    {
        $hariIni = today();
        $this->bayar($this->pesanan('ORD-BARU-1'), '15000.00', $hariIni->copy()->setTime(9, 0));

        $this->actingAs($this->kasir)->get('/dashboard')
            ->assertOk()
            ->assertSee('Baru ada penjualan')
            ->assertDontSee('Naik 100%')
            ->assertSee('+Rp 15.000');
    }

    public function test_skala_grafik_tidak_terlalu_tinggi_dari_data_tertinggi(): void
    {
        $hariIni = today();
        $this->bayar($this->pesanan('ORD-SKALA-1'), '212000.00', $hariIni->copy()->setTime(9, 0));

        $response = $this->actingAs($this->kasir)->get('/dashboard');

        $response->assertOk();
        $skala = $response->viewData('skalaTren');
        $this->assertSame(250000.0, $skala['maks']);
        $this->assertSame(50000.0, $skala['langkah']);
    }

    public function test_grafik_memiliki_keadaan_kosong_yang_rapi_bila_belum_ada_penjualan(): void
    {
        $response = $this->actingAs($this->kasir)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Tren pendapatan')
            ->assertSee('Belum ada penjualan lunas')
            ->assertSee('Rp 0')
            ->assertSee('Tetap 0%')
            ->assertDontSee('tren-chart-title');

        $this->assertSame('tetap', $response->viewData('perbandingan')['arah']);
    }
}

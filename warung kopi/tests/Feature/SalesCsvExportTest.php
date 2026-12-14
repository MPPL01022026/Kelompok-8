<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Ekspor CSV laporan penjualan: hanya admin, isi dan totalnya cocok dengan halaman laporan. */
final class SalesCsvExportTest extends TestCase
{
    private User $kasir;

    private User $admin;

    private Menu $menu;

    private DiningTable $meja;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();

        $this->kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true, 'name' => 'Kasir Sore']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Category::create(['name' => 'Kopi']);
        $this->menu = Menu::create([
            'category_id' => $kategori->id,
            'name' => 'Kopi Susu',
            'price' => '10000.00',
            'is_available' => true,
        ]);
        $this->meja = DiningTable::create(['number' => '01', 'is_active' => true]);
    }

    private function transaksi(string $nomor, int $jumlah, int $tunai, string $dibayarPada): void
    {
        $total = 10000 * $jumlah;
        $pesanan = Order::create([
            'order_number' => $nomor,
            'dining_table_id' => $this->meja->id,
            'created_by' => $this->kasir->id,
            'order_type' => 'dine_in',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'total_amount' => $total.'.00',
            'ordered_at' => $dibayarPada,
        ]);
        $pesanan->items()->create([
            'menu_id' => $this->menu->id,
            'quantity' => $jumlah,
            'unit_price' => '10000.00',
            'subtotal' => $total.'.00',
        ]);
        Payment::create([
            'order_id' => $pesanan->id,
            'cashier_id' => $this->kasir->id,
            'transaction_number' => 'TRX-'.$nomor,
            'method' => 'tunai',
            'subtotal' => $total.'.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => $total.'.00',
            'amount_received' => $tunai.'.00',
            'change_amount' => ($tunai - $total).'.00',
            'status' => 'lunas',
            'paid_at' => $dibayarPada,
        ]);
    }

    /** @return list<list<string>> */
    private function barisCsv(string $isi): array
    {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        $hasil = [];
        foreach (preg_split('/\r\n|\n|\r/', trim($isi)) as $baris) {
            if ($baris === '') {
                continue;
            }
            $hasil[] = str_getcsv($baris, ';', '"', '');
        }

        return $hasil;
    }

    public function test_admin_mengunduh_csv_transaksi_lunas_pada_tanggal_terpilih(): void
    {
        $this->transaksi('ORD-A', 2, 50000, '2026-12-15 09:15:00');
        $this->transaksi('ORD-B', 3, 30000, '2026-12-15 14:40:00');
        $this->transaksi('ORD-C', 4, 40000, '2026-12-16 10:00:00');

        $response = $this->actingAs($this->admin)->get('/internal-api/sales/export?tanggal=2026-12-15');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('laporan-penjualan-2026-12-15.csv', $response->headers->get('content-disposition'));

        $baris = $this->barisCsv($response->streamedContent());
        $this->assertSame('Nomor pesanan', $baris[0][0]);
        $this->assertSame('Metode pembayaran', $baris[0][9]);

        $this->assertSame(['ORD-A', '2026-12-15', '09:15', 'Meja 01', 'Kasir Sore', 'Kopi Susu x2', '20000,00', '50000,00', '30000,00', 'tunai'], $baris[1]);
        $this->assertSame('ORD-B', $baris[2][0]);
        $this->assertSame(['Total transaksi', '2'], $baris[3]);
        // Pendapatan memakai total pesanan, bukan uang tunai yang diterima.
        $this->assertSame(['Total pendapatan', '50000,00'], $baris[4]);
        $this->assertNotContains('ORD-C', array_column($baris, 0));
    }

    public function test_tanggal_tanpa_transaksi_tetap_mengunduh_kepala_dan_total_nol(): void
    {
        $response = $this->actingAs($this->admin)->get('/internal-api/sales/export?tanggal=2026-12-20');
        $response->assertOk();
        $baris = $this->barisCsv($response->streamedContent());

        $this->assertCount(1 + 2, $baris);
        $this->assertSame('Nomor pesanan', $baris[0][0]);
        $this->assertSame(['Total transaksi', '0'], $baris[1]);
        $this->assertSame(['Total pendapatan', '0,00'], $baris[2]);
    }

    public function test_kasir_dan_tamu_tidak_bisa_mengekspor(): void
    {
        $this->actingAs($this->kasir)->get('/internal-api/sales/export?tanggal=2026-12-15')->assertForbidden();
    }

    public function test_tamu_diaraahkan_ke_halaman_masuk(): void
    {
        $this->get('/internal-api/sales/export?tanggal=2026-12-15')->assertRedirect('/login');
    }
}

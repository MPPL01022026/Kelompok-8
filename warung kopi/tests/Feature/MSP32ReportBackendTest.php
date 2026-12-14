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

final class MSP32ReportBackendTest extends TestCase
{
    private User $kasir;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
        $this->kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function buatTransaksiLunas(string $nomor, int $jumlah, string $dibayarPada): Order
    {
        $kategori = Category::firstOrCreate(['name' => 'Kopi']);
        $menu = Menu::firstOrCreate(
            ['name' => 'Kopi Susu'],
            ['category_id' => $kategori->id, 'price' => '20000.00', 'is_available' => true]
        );
        $meja = DiningTable::firstOrCreate(['number' => '01'], ['is_active' => true]);
        $total = 20000 * $jumlah;
        $pesanan = Order::create([
            'order_number' => $nomor,
            'dining_table_id' => $meja->id,
            'created_by' => $this->kasir->id,
            'order_type' => 'dine_in',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'total_amount' => $total.'.00',
            'ordered_at' => $dibayarPada,
        ]);
        $pesanan->items()->create([
            'menu_id' => $menu->id,
            'quantity' => $jumlah,
            'unit_price' => '20000.00',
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
            'amount_received' => $total.'.00',
            'change_amount' => '0.00',
            'status' => 'lunas',
            'paid_at' => $dibayarPada,
        ]);

        return $pesanan;
    }

    public function test_riwayat_hanya_transaksi_lunas_dan_bisa_filter_tanggal(): void
    {
        $this->buatTransaksiLunas('ORD-1', 1, '2026-12-10 10:00:00');
        $this->buatTransaksiLunas('ORD-2', 2, '2026-12-12 10:00:00');
        Order::create([
            'order_number' => 'ORD-3',
            'created_by' => $this->kasir->id,
            'order_type' => 'take_away',
            'status' => 'menunggu',
            'payment_status' => 'belum_dibayar',
            'total_amount' => '20000.00',
            'ordered_at' => now(),
        ]);

        $this->actingAs($this->kasir)->getJson('/internal-api/history')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.order_number', 'ORD-2')
            ->assertJsonPath('data.0.payment.method', 'tunai')
            ->assertJsonPath('data.0.items.0.menu.name', 'Kopi Susu');

        $this->actingAs($this->kasir)->getJson('/internal-api/history?dari=2026-12-11&sampai=2026-12-12')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'ORD-2');
    }

    public function test_laporan_penjualan_per_tanggal(): void
    {
        $this->buatTransaksiLunas('ORD-1', 1, '2026-12-12 09:00:00');
        $this->buatTransaksiLunas('ORD-2', 2, '2026-12-12 11:00:00');
        $this->buatTransaksiLunas('ORD-3', 5, '2026-12-11 11:00:00');

        $this->actingAs($this->admin)->getJson('/internal-api/sales?tanggal=2026-12-12')
            ->assertOk()
            ->assertJsonPath('data.tanggal', '2026-12-12')
            ->assertJsonPath('data.total_transaksi', 2)
            ->assertJsonPath('data.total_pendapatan', 60000)
            ->assertJsonPath('data.menu_terlaris.0.nama', 'Kopi Susu')
            ->assertJsonPath('data.menu_terlaris.0.jumlah', 3);
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/internal-api/history')->assertUnauthorized();
        $this->getJson('/internal-api/sales')->assertUnauthorized();
    }

    public function test_kasir_boleh_riwayat_tetapi_tidak_boleh_laporan(): void
    {
        $this->actingAs($this->kasir)->getJson('/internal-api/history')->assertOk();
        $this->actingAs($this->kasir)->getJson('/internal-api/sales')->assertForbidden();
        $this->actingAs($this->kasir)->get('/laporan')->assertForbidden();
        $this->actingAs($this->kasir)->get('/riwayat')->assertOk();
    }
}

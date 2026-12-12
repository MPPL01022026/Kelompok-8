<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MSP30OrderStatusTest extends TestCase
{
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
        $this->kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
    }

    private function buatPesanan(string $nomor, string $status = 'menunggu', string $statusBayar = 'belum_dibayar'): Order
    {
        $kategori = Category::firstOrCreate(['name' => 'Kopi']);
        $menu = Menu::firstOrCreate(
            ['name' => 'Kopi Susu'],
            ['category_id' => $kategori->id, 'price' => '20000.00', 'is_available' => true]
        );
        $meja = DiningTable::firstOrCreate(['number' => '01'], ['is_active' => true]);
        $pesanan = Order::create([
            'order_number' => $nomor,
            'dining_table_id' => $meja->id,
            'created_by' => $this->kasir->id,
            'order_type' => 'dine_in',
            'status' => $status,
            'payment_status' => $statusBayar,
            'total_amount' => '20000.00',
            'ordered_at' => now(),
        ]);
        $pesanan->items()->create([
            'menu_id' => $menu->id,
            'quantity' => 1,
            'unit_price' => '20000.00',
            'subtotal' => '20000.00',
        ]);

        return $pesanan;
    }

    public function test_order_list_page_and_endpoint_require_active_cashier(): void
    {
        $this->get('/pesanan')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'waiter', 'is_active' => true]))
            ->get('/pesanan')->assertForbidden();
        $this->actingAs($this->kasir)->get('/pesanan')
            ->assertOk()->assertSee('Daftar pesanan');
    }

    public function test_status_flow_menunggu_diproses_selesai(): void
    {
        $pesanan = $this->buatPesanan('ORD-ALUR-STATUS');

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$pesanan->id}/status", ['status' => 'diproses'])
            ->assertOk()->assertJsonPath('data.status', 'diproses');

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$pesanan->id}/status", ['status' => 'selesai'])
            ->assertOk()->assertJsonPath('data.status', 'selesai');

        $this->assertSame('selesai', $pesanan->fresh()->status);
    }

    public function test_illegal_transitions_are_rejected(): void
    {
        $menunggu = $this->buatPesanan('ORD-LOMPAT', 'menunggu');
        $selesai = $this->buatPesanan('ORD-SUDAH-SELESAI', 'selesai');
        $dibatalkan = $this->buatPesanan('ORD-SUDAH-BATAL', 'dibatalkan');

        // menunggu tidak boleh langsung selesai atau mundur.
        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$menunggu->id}/status", ['status' => 'selesai'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        // selesai dan dibatalkan adalah status akhir.
        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$selesai->id}/status", ['status' => 'diproses'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$dibatalkan->id}/status", ['status' => 'menunggu'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        // Nilai di luar daftar ditolak.
        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$menunggu->id}/status", ['status' => 'terbang'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertSame('menunggu', $menunggu->fresh()->status);
    }

    public function test_paid_order_cannot_be_cancelled_but_unpaid_can(): void
    {
        $lunas = $this->buatPesanan('ORD-LUNAS', 'diproses', 'lunas');
        $belum = $this->buatPesanan('ORD-BELUM-LUNAS', 'menunggu');

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$lunas->id}/status", ['status' => 'dibatalkan'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$belum->id}/status", ['status' => 'dibatalkan'])
            ->assertOk()->assertJsonPath('data.status', 'dibatalkan');
    }

    public function test_index_filters_by_status(): void
    {
        $this->buatPesanan('ORD-MENUNGGU', 'menunggu');
        $this->buatPesanan('ORD-DIPROSES', 'diproses');
        $this->buatPesanan('ORD-SELESAI', 'selesai');

        $this->actingAs($this->kasir)->getJson('/internal-api/orders')
            ->assertOk()->assertJsonCount(3, 'data');
        $this->actingAs($this->kasir)->getJson('/internal-api/orders?status=diproses')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'ORD-DIPROSES')
            ->assertJsonPath('data.0.items.0.menu.name', 'Kopi Susu');
        $this->actingAs($this->kasir)->getJson('/internal-api/orders?status=aneh')
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }
}

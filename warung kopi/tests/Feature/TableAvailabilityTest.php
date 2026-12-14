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

/**
 * Meja terisi diturunkan dari pesanan aktif: belum lunas dan tidak dibatalkan,
 * apa pun status prosesnya. Status "selesai" tidak membebaskan meja.
 */
final class TableAvailabilityTest extends TestCase
{
    private User $kasir;

    private Menu $menu;

    private DiningTable $mejaSatu;

    private DiningTable $mejaDua;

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
        $this->mejaSatu = DiningTable::create(['number' => '01', 'is_active' => true]);
        $this->mejaDua = DiningTable::create(['number' => '02', 'is_active' => true]);
    }

    private function pesananMeja(DiningTable $meja, string $status = 'menunggu', string $bayar = 'belum_dibayar'): Order
    {
        $pesanan = Order::create([
            'order_number' => 'ORD-'.strtoupper(uniqid()),
            'dining_table_id' => $meja->id,
            'created_by' => $this->kasir->id,
            'order_type' => 'dine_in',
            'status' => $status,
            'payment_status' => $bayar,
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

    private function payloadMeja(DiningTable $meja): array
    {
        return [
            'order_type' => 'dine_in',
            'dining_table_id' => $meja->id,
            'items' => [['menu_id' => $this->menu->id, 'quantity' => 1]],
        ];
    }

    public function test_daftar_meja_menandai_meja_yang_sedang_terisi(): void
    {
        $this->pesananMeja($this->mejaSatu);

        $this->actingAs($this->kasir)->getJson('/internal-api/orders/create')
            ->assertOk()
            ->assertJsonPath('data.dining_tables.0.number', '01')
            ->assertJsonPath('data.dining_tables.0.is_occupied', true)
            ->assertJsonPath('data.dining_tables.1.number', '02')
            ->assertJsonPath('data.dining_tables.1.is_occupied', false);
    }

    public function test_server_menolak_pesanan_baru_ke_meja_terisi(): void
    {
        $this->pesananMeja($this->mejaSatu);

        $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', $this->payloadMeja($this->mejaSatu))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dining_table_id')
            ->assertJsonPath('errors.dining_table_id.0', 'Meja 01 sedang dipakai pesanan yang belum lunas. Pilih meja lain atau selesaikan pembayarannya dahulu.');

        $this->assertSame(1, Order::count());
    }

    public function test_meja_terisi_walau_pesanan_sudah_selesai_tetapi_belum_lunas(): void
    {
        $this->pesananMeja($this->mejaSatu, 'selesai');

        $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', $this->payloadMeja($this->mejaSatu))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dining_table_id');
    }

    public function test_meja_bebas_setelah_pesanan_lunas(): void
    {
        $pesanan = $this->pesananMeja($this->mejaSatu);

        $this->actingAs($this->kasir)
            ->postJson("/internal-api/orders/{$pesanan->id}/payment", ['amount_received' => '20000', 'method' => 'tunai'])
            ->assertCreated();

        $this->actingAs($this->kasir)->getJson('/internal-api/orders/create')
            ->assertOk()
            ->assertJsonPath('data.dining_tables.0.is_occupied', false);

        $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', $this->payloadMeja($this->mejaSatu))
            ->assertCreated();
    }

    public function test_meja_bebas_setelah_pesanan_dibatalkan(): void
    {
        $pesanan = $this->pesananMeja($this->mejaSatu);

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/orders/{$pesanan->id}/status", ['status' => 'dibatalkan'])
            ->assertOk();

        $this->actingAs($this->kasir)->getJson('/internal-api/orders/create')
            ->assertOk()
            ->assertJsonPath('data.dining_tables.0.is_occupied', false);

        $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', $this->payloadMeja($this->mejaSatu))
            ->assertCreated();
    }

    public function test_meja_lain_tetap_bisa_dipakai_dan_bawa_pulang_tidak_mengambil_meja(): void
    {
        $this->pesananMeja($this->mejaSatu);

        $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', $this->payloadMeja($this->mejaDua))
            ->assertCreated();

        $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', [
                'order_type' => 'take_away',
                'items' => [['menu_id' => $this->menu->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $this->assertSame(3, Order::count());
        // Dua meja terisi pesanan makan di tempat, pesanan bawa pulang tidak menambah.
        $this->assertCount(2, Order::occupiedTableIds());
    }
}

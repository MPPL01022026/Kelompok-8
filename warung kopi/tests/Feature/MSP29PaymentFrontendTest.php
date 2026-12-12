<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MSP29PaymentFrontendTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
    }

    private function buatPesanan(User $kasir, string $nomor, string $status, string $statusBayar): Order
    {
        $kategori = Category::firstOrCreate(['name' => 'Kopi']);
        $menu = Menu::firstOrCreate(
            ['name' => 'Kopi Susu'],
            ['category_id' => $kategori->id, 'price' => '20000.00', 'is_available' => true]
        );
        $pesanan = Order::create([
            'order_number' => $nomor,
            'created_by' => $kasir->id,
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

    public function test_payment_page_requires_an_active_cashier(): void
    {
        $this->get('/pembayaran')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'waiter', 'is_active' => true]))
            ->get('/pembayaran')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'kasir', 'is_active' => true]))
            ->get('/pembayaran')->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee('Pesanan belum dibayar')
            ->assertSee('/internal-api/orders/unpaid');
    }

    public function test_unpaid_endpoint_only_lists_payable_orders(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $this->buatPesanan($kasir, 'ORD-BELUM-BAYAR', 'menunggu', 'belum_dibayar');
        $this->buatPesanan($kasir, 'ORD-SUDAH-LUNAS', 'selesai', 'lunas');
        $this->buatPesanan($kasir, 'ORD-DIBATALKAN', 'dibatalkan', 'belum_dibayar');

        $this->actingAs($kasir)->getJson('/internal-api/orders/unpaid')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'ORD-BELUM-BAYAR')
            ->assertJsonPath('data.0.items_count', 1);
    }

    public function test_cashier_can_pay_from_page_endpoints_and_order_leaves_unpaid_list(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $pesanan = $this->buatPesanan($kasir, 'ORD-BAYAR-INI', 'diproses', 'belum_dibayar');

        $this->actingAs($kasir)
            ->getJson("/internal-api/orders/{$pesanan->id}/payment")
            ->assertOk()
            ->assertJsonPath('data.order_number', 'ORD-BAYAR-INI');

        $this->actingAs($kasir)
            ->postJson("/internal-api/orders/{$pesanan->id}/payment", [
                'amount_received' => '50000',
                'method' => 'tunai',
            ])
            ->assertCreated()
            ->assertJsonPath('data.change_amount', '30000.00');

        $this->actingAs($kasir)->getJson('/internal-api/orders/unpaid')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}

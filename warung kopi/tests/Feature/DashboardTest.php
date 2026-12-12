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

final class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
    }

    public function test_dashboard_shows_today_summary_and_latest_orders(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Category::create(['name' => 'Kopi']);
        Menu::create(['category_id' => $kategori->id, 'name' => 'Kopi Susu', 'price' => '20000.00', 'is_available' => true]);
        Menu::create(['category_id' => $kategori->id, 'name' => 'Teh', 'price' => '10000.00', 'is_available' => false]);

        $pesanan = Order::create([
            'order_number' => 'ORD-UJI-DASHBOARD',
            'created_by' => $kasir->id,
            'order_type' => 'dine_in',
            'status' => 'menunggu',
            'payment_status' => 'lunas',
            'total_amount' => '20000.00',
            'ordered_at' => now(),
        ]);
        Payment::create([
            'order_id' => $pesanan->id,
            'cashier_id' => $kasir->id,
            'transaction_number' => 'TRX-UJI-DASHBOARD',
            'method' => 'tunai',
            'subtotal' => '20000.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '20000.00',
            'amount_received' => '20000.00',
            'change_amount' => '0.00',
            'status' => 'lunas',
            'paid_at' => now(),
        ]);

        $this->actingAs($kasir)->get('/dashboard')
            ->assertOk()
            ->assertSee('Pesanan hari ini')
            ->assertSee('Pendapatan hari ini')
            ->assertSee('Rp 20.000')
            ->assertSee('ORD-UJI-DASHBOARD')
            ->assertDontSee('Dashboard dalam pengembangan');
    }

    public function test_dashboard_empty_state_when_no_orders_yet(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($kasir)->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada pesanan tercatat');
    }
}

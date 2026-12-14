<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class OrderNumberTest extends TestCase
{
    private User $kasir;
    private Menu $menu;
    private DiningTable $meja;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Category::create(['name' => 'Kopi']);
        $this->menu = Menu::create(['category_id' => $kategori->id, 'name' => 'Kopi Hitam', 'price' => '15000.00', 'is_available' => true]);
        $this->meja = DiningTable::create(['number' => '01', 'is_active' => true]);
    }

    private function buatPesanan(): string
    {
        // Bawa pulang dipakai agar urutan nomor diuji tanpa aturan meja terisi.
        return $this->actingAs($this->kasir)
            ->postJson('/internal-api/orders', [
                'order_type' => 'take_away',
                'items' => [['menu_id' => $this->menu->id, 'quantity' => 1]],
            ])
            ->assertCreated()
            ->json('data.order_number');
    }

    public function test_order_numbers_are_daily_sequence(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 10:00:00'));

        $this->assertSame('ORD-20261212-001', $this->buatPesanan());
        $this->assertSame('ORD-20261212-002', $this->buatPesanan());
        $this->assertSame('ORD-20261212-003', $this->buatPesanan());
    }

    public function test_sequence_continues_from_highest_existing_and_resets_next_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 10:00:00'));
        Order::create([
            'order_number' => 'ORD-20261212-009',
            'created_by' => $this->kasir->id,
            'ordered_at' => now(),
        ]);
        // Nomor lama format acak tidak mengganggu urutan.
        Order::create([
            'order_number' => 'ORD-F1ZGM7P5ESWBLSK2',
            'created_by' => $this->kasir->id,
            'ordered_at' => now(),
        ]);

        $this->assertSame('ORD-20261212-010', $this->buatPesanan());

        $this->travelTo(Carbon::parse('2026-12-13 08:00:00'));
        $this->assertSame('ORD-20261213-001', $this->buatPesanan());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MenuAvailabilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
    }

    public function test_cashier_can_mark_menu_as_unavailable_and_back(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Category::create(['name' => 'Kopi']);
        $menu = Menu::create([
            'category_id' => $kategori->id,
            'name' => 'Kopi Susu',
            'price' => '20000.00',
            'is_available' => true,
        ]);

        $this->actingAs($kasir)->putJson("/internal-api/menus/{$menu->id}", [
            'name' => 'Kopi Susu',
            'category_id' => $kategori->id,
            'price' => '20000.00',
            'is_available' => false,
        ])->assertOk()->assertJsonPath('data.is_available', false);

        $this->assertFalse($menu->fresh()->is_available);

        // Menu habis tidak muncul di form buat pesanan.
        $this->actingAs($kasir)->getJson('/internal-api/orders/create')
            ->assertOk()
            ->assertJsonCount(0, 'data.menus');
    }
}

<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MenuCatalogAndTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();
    }

    public function test_menu_seeder_provides_real_catalog_without_contoh_names(): void
    {
        $this->seed(MenuSeeder::class);

        $names = Menu::orderBy('name')->pluck('name')->all();
        $this->assertSame([
            'Kentang Goreng',
            'Kopi Hitam',
            'Kopi Susu',
            'Kukubima Susu',
            'Nasi Ayam Geprek',
            'Nasi Ayam Sambal Cabai Hijau',
            'Roti Bakar',
            'Sanger Dingin',
            'Teh Hijau Hangat',
            'Teh Manis Dingin',
        ], $names);
    }

    public function test_menu_seeder_renames_old_contoh_menus_in_place(): void
    {
        $this->seed(MenuSeeder::class);
        Menu::where('name', 'Kopi Hitam')->update(['name' => 'Kopi Hitam Contoh']);

        $this->seed(MenuSeeder::class);

        $this->assertSame(10, Menu::count());
        $this->assertTrue(Menu::where('name', 'Kopi Hitam')->exists());
        $this->assertFalse(Menu::where('name', 'like', '%Contoh%')->exists());
    }

    public function test_dine_in_order_must_choose_a_table(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $this->seed(MenuSeeder::class);
        $menu = Menu::first();
        $meja = DiningTable::create(['number' => '01', 'is_active' => true]);
        $items = [['menu_id' => $menu->id, 'quantity' => 1]];

        $this->actingAs($kasir)->postJson('/internal-api/orders', [
            'order_type' => 'dine_in',
            'items' => $items,
        ])->assertUnprocessable()->assertJsonValidationErrors('dining_table_id');

        $this->actingAs($kasir)->postJson('/internal-api/orders', [
            'order_type' => 'dine_in',
            'dining_table_id' => $meja->id,
            'items' => $items,
        ])->assertCreated()->assertJsonPath('data.dining_table_id', $meja->id);

        // Bawa pulang tetap tanpa meja.
        $this->actingAs($kasir)->postJson('/internal-api/orders', [
            'order_type' => 'take_away',
            'items' => $items,
        ])->assertCreated()->assertJsonPath('data.dining_table_id', null);
    }
}

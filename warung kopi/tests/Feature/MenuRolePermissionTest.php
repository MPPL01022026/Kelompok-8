<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pembagian peran: admin memegang menu penuh dan laporan penjualan, kasir
 * hanya operasional harian dan menandai menu habis atau tersedia.
 */
final class MenuRolePermissionTest extends TestCase
{
    private User $kasir;

    private User $admin;

    private Category $kategori;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->withoutVite();

        $this->kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->kategori = Category::create(['name' => 'Kopi']);
        $this->menu = Menu::create([
            'category_id' => $this->kategori->id,
            'name' => 'Kopi Susu',
            'price' => '20000.00',
            'is_available' => true,
        ]);
    }

    public function test_kasir_tidak_bisa_menambah_mengubah_atau_menghapus_menu(): void
    {
        $this->actingAs($this->kasir)->postJson('/internal-api/menus', [
            'name' => 'Latte',
            'category_id' => $this->kategori->id,
            'price' => '25000.00',
        ])->assertForbidden();

        $this->actingAs($this->kasir)->putJson("/internal-api/menus/{$this->menu->id}", [
            'name' => 'Kopi Susu Manis',
            'category_id' => $this->kategori->id,
            'price' => '99000.00',
        ])->assertForbidden();

        $this->actingAs($this->kasir)->deleteJson("/internal-api/menus/{$this->menu->id}")->assertForbidden();

        $this->assertSame(1, Menu::count());
        $this->assertSame('Kopi Susu', $this->menu->fresh()->name);
        $this->assertSame('20000.00', $this->menu->fresh()->price);
    }

    public function test_kasir_tetap_bisa_menandai_menu_habis_dan_tersedia(): void
    {
        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/menus/{$this->menu->id}/availability", ['is_available' => false])
            ->assertOk()
            ->assertJsonPath('data.is_available', false);

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/menus/{$this->menu->id}/availability", ['is_available' => true])
            ->assertOk()
            ->assertJsonPath('data.is_available', true);

        $this->actingAs($this->kasir)
            ->patchJson("/internal-api/menus/{$this->menu->id}/availability", ['is_available' => 'bukan-boolean'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_available');
    }

    public function test_kasir_tidak_bisa_membuka_laporan_penjualan_atau_ekspornya(): void
    {
        $this->actingAs($this->kasir)->get('/laporan')->assertForbidden();
        $this->actingAs($this->kasir)->getJson('/internal-api/sales')->assertForbidden();
        $this->actingAs($this->kasir)->get('/internal-api/sales/export?tanggal=2026-12-15')->assertForbidden();
        $this->actingAs($this->kasir)->getJson('/internal-api/history')->assertOk();
    }

    public function test_admin_tetap_bisa_mengelola_menu_dan_membuka_laporan(): void
    {
        $id = $this->actingAs($this->admin)->postJson('/internal-api/menus', [
            'name' => 'Latte',
            'category_id' => $this->kategori->id,
            'price' => '25000.00',
        ])->assertCreated()->json('data.id');

        $this->actingAs($this->admin)->putJson("/internal-api/menus/{$id}", [
            'name' => 'Latte Manis',
            'category_id' => $this->kategori->id,
            'price' => '26000.00',
        ])->assertOk();

        $this->actingAs($this->admin)->deleteJson("/internal-api/menus/{$id}")->assertOk();
        $this->actingAs($this->admin)->get('/laporan')->assertOk();
        $this->actingAs($this->admin)->getJson('/internal-api/sales')->assertOk();
    }

    public function test_halaman_menu_menyembunyikan_tombol_kelola_untuk_kasir(): void
    {
        $this->actingAs($this->kasir)->get('/menu')
            ->assertOk()
            ->assertSee('Kelola menu')
            ->assertDontSee('Tambah menu baru')
            ->assertDontSee('menu-form');

        $this->actingAs($this->admin)->get('/menu')
            ->assertOk()
            ->assertSee('Tambah menu baru')
            ->assertSee('menu-form');
    }
}

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;

/** Katalog menu awal warung kopi. Harga dapat diubah kasir lewat halaman Kelola menu. */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // Menu contoh lama diganti namanya di tempat agar pesanan lama tetap terhubung.
        foreach ([
            'Kopi Hitam Contoh' => 'Kopi Hitam',
            'Kopi Susu Contoh' => 'Kopi Susu',
            'Teh Contoh' => 'Teh Manis Dingin',
            'Roti Bakar Contoh' => 'Roti Bakar',
            'Kentang Goreng Contoh' => 'Kentang Goreng',
        ] as $lama => $baru) {
            Menu::withTrashed()->where('name', $lama)->update(['name' => $baru]);
        }

        foreach ([
            ['Kopi', 'Kopi Hitam', '15000.00'],
            ['Kopi', 'Kopi Susu', '20000.00'],
            ['Kopi', 'Sanger Dingin', '12000.00'],
            ['Non-Kopi', 'Teh Manis Dingin', '8000.00'],
            ['Non-Kopi', 'Teh Hijau Hangat', '8000.00'],
            ['Non-Kopi', 'Kukubima Susu', '10000.00'],
            ['Makanan', 'Roti Bakar', '18000.00'],
            ['Makanan', 'Nasi Ayam Geprek', '18000.00'],
            ['Makanan', 'Nasi Ayam Sambal Cabai Hijau', '18000.00'],
            ['Camilan', 'Kentang Goreng', '16000.00'],
        ] as [$categoryName, $name, $price]) {
            $category = Category::where('name', $categoryName)->firstOrFail();
            // Include deleted items to avoid recreating a deliberately deleted menu.
            Menu::withTrashed()->firstOrCreate(
                ['category_id' => $category->id, 'name' => $name],
                ['price' => $price, 'is_available' => true],
            );
        }
    }
}

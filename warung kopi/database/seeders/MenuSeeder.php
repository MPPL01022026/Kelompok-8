<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;

/** Katalog menu awal warung kopi. Harga dapat diubah admin lewat halaman Kelola menu. */
class MenuSeeder extends Seeder
{
    /**
     * Gambar bawaan tiap menu. File tinggal di public/images/menu dan ikut
     * ter-commit, jadi clone baru langsung bergambar tanpa upload ulang.
     */
    private const GAMBAR = [
        'Kopi Hitam' => 'kopi-hitam.jpg',
        'Kopi Susu' => 'kopi-susu.jpg',
        'Sanger Dingin' => 'sanger-dingin.jpg',
        'Teh Manis Dingin' => 'teh-manis-dingin.jpg',
        'Teh Hijau Hangat' => 'teh-hijau-hangat.jpg',
        'Kukubima Susu' => 'kukubima-susu.jpg',
        'Roti Bakar' => 'roti-bakar.jpg',
        'Nasi Ayam Geprek' => 'nasi-ayam-geprek.jpg',
        'Nasi Ayam Sambal Cabai Hijau' => 'nasi-ayam-sambal-cabai-hijau.jpg',
        'Kentang Goreng' => 'kentang-goreng.jpg',
    ];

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
            $gambar = Menu::BUILT_IN_FOLDER.'/'.self::GAMBAR[$name];

            // Include deleted items to avoid recreating a deliberately deleted menu.
            // Menu yang sudah ada tidak diubah harganya, statusnya, atau gambarnya;
            // gambar bawaan hanya diisi bila menu itu belum punya gambar.
            $menu = Menu::withTrashed()->firstOrCreate(
                ['category_id' => $category->id, 'name' => $name],
                ['price' => $price, 'is_available' => true, 'image_path' => $gambar],
            );

            if (! $menu->trashed() && ! $menu->image_path) {
                $menu->update(['image_path' => $gambar]);
            }
        }
    }
}

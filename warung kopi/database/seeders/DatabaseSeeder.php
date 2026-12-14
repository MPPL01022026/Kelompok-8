<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Satu perintah migrate --seed sudah cukup untuk mencoba aplikasi:
        // akun demo, kategori dan menu contoh, lalu sepuluh meja.
        $this->call([
            UserSeeder::class,
            MenuSeeder::class,
            DiningTableSeeder::class,
        ]);
    }
}

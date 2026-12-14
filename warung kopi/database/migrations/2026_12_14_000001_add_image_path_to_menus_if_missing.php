<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom gambar menu. Instalasi baru sudah mendapat kolom ini dari
 * create_menus_table, jadi migrasi ini hanya menambahkannya pada database
 * lama yang belum punya kolom tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('menus', 'image_path')) {
            return;
        }

        Schema::table('menus', function (Blueprint $table) {
            $table->string('image_path', 255)->nullable()->after('is_available');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('menus', 'image_path')) {
            return;
        }

        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};

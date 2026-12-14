<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use SoftDeletes;

    /** Gambar bawaan proyek di public/images/menu, ikut ter-commit. */
    public const BUILT_IN_FOLDER = 'images/menu';

    protected $fillable = ['category_id', 'name', 'description', 'price', 'is_available', 'image_path'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_available' => 'boolean'];
    }

    /** URL gambar siap pakai untuk halaman dan JSON; null bila menu belum punya gambar. */
    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        // URL relatif agar gambar tetap tampil walau aplikasi dibuka lewat
        // localhost, 127.0.0.1, atau alamat LAN. Gambar bawaan langsung dari
        // public/images/menu; gambar upload admin dilayani dari disk public.
        return static::isBuiltInImagePath($this->image_path)
            ? '/'.$this->image_path
            : '/storage/'.$this->image_path;
    }

    /** True bila path menunjuk gambar bawaan di public/images/menu. */
    public static function isBuiltInImagePath(?string $path): bool
    {
        return $path !== null && str_starts_with($path, self::BUILT_IN_FOLDER.'/');
    }

    public function hasBuiltInImage(): bool
    {
        return static::isBuiltInImagePath($this->image_path);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}

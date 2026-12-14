<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['order_number', 'dining_table_id', 'created_by', 'order_type', 'status', 'payment_status', 'total_amount', 'notes', 'ordered_at'];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2', 'ordered_at' => 'datetime'];
    }

    /**
     * Pesanan makan di tempat yang masih menempati mejanya: belum lunas dan
     * tidak dibatalkan. Status proses tidak dipakai, karena "selesai" berarti
     * pesanan sudah sampai ke meja, bukan pelanggan sudah pergi.
     */
    public function scopeOccupiesTable(Builder $query): Builder
    {
        return $query
            ->where('order_type', 'dine_in')
            ->whereNotNull('dining_table_id')
            ->where('payment_status', '!=', 'lunas')
            ->where('status', '!=', 'dibatalkan');
    }

    /** @return list<int> */
    public static function occupiedTableIds(): array
    {
        return static::query()->occupiesTable()->distinct()->pluck('dining_table_id')->all();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }
}

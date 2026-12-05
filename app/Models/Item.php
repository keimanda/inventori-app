<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'item_code',
        'barcode',
        'name',
        'item_type',
        'category_id',
        'unit',
        'buy_price',
        'sell_price',
        'stock',
        'minimum_stock',
        'rack_location',
        'expiry_date',
        'description',
        'image_data',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function getStockStatusAttribute(): string
    {
        return $this->stock <= $this->minimum_stock ? 'Menipis' : 'Aman';
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->expiry_date !== null
            && ! $this->expiry_date->isPast()
            && $this->expiry_date->lte(now()->addDays(30));
    }
}
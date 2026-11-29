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
        'description',
        'image_data',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function getStockStatusAttribute()
    {
        return $this->stock <= $this->minimum_stock
            ? 'Menipis'
            : 'Aman';
    }
}
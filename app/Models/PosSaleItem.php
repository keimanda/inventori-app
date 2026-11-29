<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosSaleItem extends Model
{
    protected $fillable = [
        'pos_sale_id',
        'item_id',
        'quantity',
        'buy_price',
        'sell_price',
        'subtotal',
    ];

    public function sale()
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }
}
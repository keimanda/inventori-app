<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosSale extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'total_amount',
        'total_profit',
        'paid_amount',
        'change_amount',
        'payment_method',
        'notes',
    ];

    public function items()
    {
        return $this->hasMany(PosSaleItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
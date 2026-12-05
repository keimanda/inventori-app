<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosSale extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'total_amount',
        'discount_amount',
        'total_profit',
        'paid_amount',
        'change_amount',
        'payment_method',
        'status',
        'notes',
        'void_reason',
        'voided_by',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'voided_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(PosSaleItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
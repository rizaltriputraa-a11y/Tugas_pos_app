<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentsMaster extends Model
{
    protected $table = 'payments_master';

    protected $fillable = [
        'sale_id',
        'total_items',
        'total_price',
        'discount_percent',
        'discount_amount',
        'grand_total',
        'amount_paid',
        'change_amount',
        'denominations',
    ];

    protected $casts = [
        'total_items' => 'integer',
        'total_price' => 'integer',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'integer',
        'grand_total' => 'integer',
        'amount_paid' => 'integer',
        'change_amount' => 'integer',
        'denominations' => 'array',
    ];

    public function sale()
    {
        return $this->belongsTo(SalesMaster::class, 'sale_id');
    }
}

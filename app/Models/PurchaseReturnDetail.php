<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnDetail extends Model
{
    protected $fillable = [
        'purchase_return_id',
        'purchase_detail_id',
        'product_id',
        'quantity',
        'reason',
        'note',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseReturn::class,
            'purchase_return_id'
        );
    }

    public function purchaseDetail(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseDetail::class,
            'purchase_detail_id'
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}

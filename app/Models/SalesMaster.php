<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesMaster extends Model
{
    protected $table = 'sales_master';

    protected $fillable = [
        'invoice_number',
        'cashier_id',
        'customer_id',
        'transaction_date',
        'status_edit',
        'status_hapus',
    ];

    protected $casts = [
        'transaction_date' => 'date',
    ];

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SalesDetail::class, 'sale_id');
    }

    public function activeDetails(): HasMany
    {
        return $this->hasMany(SalesDetail::class, 'sale_id')
            ->whereNull('status_hapus');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(PaymentsMaster::class, 'sale_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    protected $fillable = ['product_id', 'qty_available', 'qty_reserved'];

    protected $casts = [
        'qty_available' => 'integer',
        'qty_reserved' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function incrementQty(int $qty): void
    {
        $this->increment('qty_available', $qty);
    }

    public function decrementQty(int $qty): void
    {
        $this->decrement('qty_available', $qty);
    }
}
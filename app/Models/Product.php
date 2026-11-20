<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sku', 'name', 'category_id', 'unit_id', 'min_stock', 'price', 'image'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'min_stock' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function stock()
    {
        return $this->hasOne(Stock::class);
    }

    public function stockInItems()
    {
        return $this->hasMany(StockInItem::class);
    }

    public function stockOutItems()
    {
        return $this->hasMany(StockOutItem::class);
    }

    public function getQtyAvailableAttribute()
    {
        return $this->stock?->qty_available ?? 0;
    }

    public function getIsLowStockAttribute()
    {
        return $this->qty_available < $this->min_stock;
    }
}
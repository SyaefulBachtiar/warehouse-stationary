<?php

namespace App\Models;

use App\Models\Category;
use App\Models\Unit;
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

    protected static function booted(): void
    {
        static::creating(function (self $product) {
            if (empty($product->sku)) {
                $category = Category::find($product->category_id);
                $unit = Unit::find($product->unit_id);
                
                $catCode = $category ? strtoupper(substr($category->code ?? $category->name, 0, 3)) : 'PRD';
                $unitCode = $unit ? strtoupper(substr($unit->code ?? $unit->name, 0, 3)) : 'PCS';
                
                $latest = self::where('sku', 'like', "{$catCode}-{$unitCode}-%")
                    ->latest('id')
                    ->first();
                
                $sequence = $latest 
                    ? (int)explode('-', $latest->sku)[2] + 1 
                    : 1;
                
                $product->sku = sprintf('%s-%s-%04d', $catCode, $unitCode, $sequence);
            }
        });
    }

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
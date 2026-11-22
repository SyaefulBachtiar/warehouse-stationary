<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sku', 'name', 'category_id', 'unit', 'min_stock', 'price', 'stock', 'image',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'min_stock' => 'integer',
        'stock' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $product) {
            if (empty($product->sku)) {
                $category = Category::find($product->category_id);
                $catCode = $category ? strtoupper(substr($category->code ?? $category->name, 0, 3)) : 'PRD';

                $latest = self::where('sku', 'like', "{$catCode}-%")
                    ->latest('id')
                    ->first();

                $sequence = $latest
                    ? (int) explode('-', $latest->sku)[1] + 1
                    : 1;

                $product->sku = sprintf('%s-%04d', $catCode, $sequence);
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return ($this->stock ?? 0) > 0 && ($this->stock ?? 0) <= ($this->min_stock ?? 0);
    }

    public function getIsOutOfStockAttribute(): bool
    {
        return ($this->stock ?? 0) <= 0;
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property int|null $category_id
 * @property string $unit
 * @property int $min_stock
 * @property float|string $price
 * @property int $stock
 * @property string|null $image
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Category|null $category
 * @property-read Collection<int, StockMovement> $stockMovements
 * @property-read bool $isLowStock
 * @property-read bool $isOutOfStock
 */
class Product extends Model
{
    use HasFactory;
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
                $product->sku = self::generateUniqueSku($product->category_id);
            }
        });
    }

    public static function generateUniqueSku(?int $categoryId = null): string
    {
        $category = $categoryId ? Category::find($categoryId) : null;
        $catCode = $category ? strtoupper(substr($category->code ?? $category->name, 0, 3)) : 'PRD';

        $existingSkus = self::withTrashed()
            ->where('sku', 'like', "{$catCode}-%")
            ->pluck('sku');

        $maxSequence = 0;
        foreach ($existingSkus as $existingSku) {
            $parts = explode('-', $existingSku);
            if (isset($parts[1]) && is_numeric($parts[1])) {
                $num = (int) $parts[1];
                if ($num > $maxSequence) {
                    $maxSequence = $num;
                }
            }
        }

        $nextSequence = $maxSequence + 1;
        $candidate = sprintf('%s-%04d', $catCode, $nextSequence);

        while (self::withTrashed()->where('sku', $candidate)->exists()) {
            $nextSequence++;
            $candidate = sprintf('%s-%04d', $catCode, $nextSequence);
        }

        return $candidate;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements(): HasMany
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

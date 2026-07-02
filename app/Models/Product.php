<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Product Eloquent Model.
 *
 * @property string              $id
 * @property string              $sku
 * @property string              $name
 * @property string|null         $description
 * @property float               $price
 * @property int                 $stock_quantity
 * @property int                 $low_stock_threshold
 * @property ProductStatus       $status
 * @property \Carbon\Carbon      $created_at
 * @property \Carbon\Carbon      $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 *
 * @method static ProductFactory factory(int $count = null, array $state = [])
 * @method static Builder active()
 * @method static Builder inactive()
 * @method static Builder discontinued()
 * @method static Builder lowStock()
 * @method static Builder search(string $term)
 * @method static Builder filterByStatus(ProductStatus $status)
 */
final class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'products';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'sku',
        'name',
        'description',
        'price',
        'stock_quantity',
        'low_stock_threshold',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price'               => 'decimal:2',
        'stock_quantity'      => 'integer',
        'low_stock_threshold' => 'integer',
        'status'              => ProductStatus::class,
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
        'deleted_at'          => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'deleted_at',
    ];

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Scope: only active products.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active->value);
    }

    /**
     * Scope: only inactive products.
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Inactive->value);
    }

    /**
     * Scope: only discontinued products.
     */
    public function scopeDiscontinued(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Discontinued->value);
    }

    /**
     * Scope: products where stock is at or below the low-stock threshold.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
    }

    /**
     * Scope: full-text search by SKU or name.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->whereRaw('LOWER(sku) LIKE ?', [$like])
              ->orWhereRaw('LOWER(name) LIKE ?', [$like]);
        });
    }

    /**
     * Scope: filter by a given status enum value.
     */
    public function scopeFilterByStatus(Builder $query, ProductStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    // -------------------------------------------------------------------------
    // Accessors / Business Helpers
    // -------------------------------------------------------------------------

    /**
     * Determine whether this product is currently low on stock.
     */
    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->low_stock_threshold;
    }

    /**
     * Determine whether this product is out of stock.
     */
    public function isOutOfStock(): bool
    {
        return $this->stock_quantity === 0;
    }
}

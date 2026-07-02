<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ProductRepository — Eloquent implementation of ProductRepositoryInterface.
 *
 * Responsibilities:
 *  - All database reads and writes for the Product model.
 *  - Query building (search, filter, sort, paginate).
 *  - Atomic stock adjustments inside database transactions.
 *
 * No caching, no business logic, no event dispatching here.
 * Those concerns belong in ProductService.
 */
final class ProductRepository implements ProductRepositoryInterface
{
    /**
     * Allowed sort columns mapped to their actual DB column names.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'name'           => 'name',
        'price'          => 'price',
        'stock_quantity' => 'stock_quantity',
        'created_at'     => 'created_at',
    ];

    /**
     * @inheritDoc
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Product::query();

        // Full-text search by SKU or name
        if (! empty($filters['search'])) {
            $query->search((string) $filters['search']);
        }

        // Filter by status
        if (! empty($filters['status']) && $filters['status'] instanceof ProductStatus) {
            $query->filterByStatus($filters['status']);
        }

        // Sort — default: created_at DESC
        $sortColumn = self::SORTABLE_COLUMNS[$filters['sort_by'] ?? ''] ?? 'created_at';
        $sortDir    = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortColumn, $sortDir);

        // Per-page — capped at configured maximum
        $perPage = min(
            (int) ($filters['per_page'] ?? config('inventory.pagination.per_page', 15)),
            config('inventory.pagination.max_per_page', 100),
        );

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @inheritDoc
     */
    public function findById(string $id): ?Product
    {
        return Product::query()->find($id);
    }

    /**
     * @inheritDoc
     */
    public function findBySku(string $sku): ?Product
    {
        return Product::query()->where('sku', $sku)->first();
    }

    /**
     * @inheritDoc
     */
    public function create(array $data): Product
    {
        return Product::query()->create($data);
    }

    /**
     * @inheritDoc
     */
    public function update(Product $product, array $data): Product
    {
        $product->fill($data);
        $product->save();

        return $product->refresh();
    }

    /**
     * @inheritDoc
     */
    public function delete(Product $product): bool
    {
        return (bool) $product->delete();
    }

    /**
     * @inheritDoc
     */
    public function incrementStock(Product $product, int $quantity): Product
    {
        return DB::transaction(function () use ($product, $quantity): Product {
            // Use a fresh lock to prevent race conditions
            /** @var Product $locked */
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

            $locked->increment('stock_quantity', $quantity);

            return $locked->refresh();
        });
    }

    /**
     * @inheritDoc
     */
    public function decrementStock(Product $product, int $quantity): Product
    {
        return DB::transaction(function () use ($product, $quantity): Product {
            // Use a fresh lock to prevent race conditions
            /** @var Product $locked */
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($locked->stock_quantity < $quantity) {
                throw new InvalidArgumentException(
                    "Insufficient stock. Available: {$locked->stock_quantity}, Requested: {$quantity}."
                );
            }

            $locked->decrement('stock_quantity', $quantity);

            return $locked->refresh();
        });
    }

    /**
     * @inheritDoc
     */
    public function paginateLowStock(array $filters = []): LengthAwarePaginator
    {
        $perPage = min(
            (int) ($filters['per_page'] ?? config('inventory.pagination.per_page', 15)),
            config('inventory.pagination.max_per_page', 100),
        );

        return Product::query()
            ->lowStock()
            ->orderBy('stock_quantity', 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }
}

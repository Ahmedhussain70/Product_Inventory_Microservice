<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\ProductCreated;
use App\Events\ProductDeleted;
use App\Events\ProductUpdated;
use App\Events\StockThresholdReached;
use App\Models\Product;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * ProductService — orchestrates all product business logic.
 *
 * Responsibilities:
 *  - Coordinate between the repository and the HTTP layer.
 *  - Own all business rules (stock threshold checks, cache invalidation).
 *  - Dispatch domain events.
 *  - Log significant state changes.
 *
 * This class must NOT contain any Eloquent query building.
 * All data access is delegated to ProductRepositoryInterface.
 */
final class ProductService
{
    /**
     * Cache tag used to group all product-related cache entries.
     * Flushed atomically on any mutating operation.
     */
    private const CACHE_TAG = 'products';

    /**
     * Cache key prefix for single-product cache entries.
     */
    private const SINGLE_CACHE_PREFIX = 'product:single:';

    /**
     * Cache key prefix for paginated list cache entries.
     */
    private const LIST_CACHE_PREFIX = 'product:list:';

    public function __construct(
        private readonly ProductRepositoryInterface $repository,
    ) {}

    // -------------------------------------------------------------------------
    // Read Operations
    // -------------------------------------------------------------------------

    /**
     * Return a cached, paginated list of products.
     *
     * Cache key is derived from the full filter hash so different
     * query combinations are cached independently.
     *
     * @param  array<string, mixed> $filters
     * @return LengthAwarePaginator<Product>
     */
    public function listProducts(array $filters = []): LengthAwarePaginator
    {
        $ttl        = (int) config('inventory.cache.ttl', 3600);
        $cacheKey   = self::LIST_CACHE_PREFIX . md5(serialize($filters));

        // When TTL is 0 caching is disabled — bypass entirely
        if ($ttl === 0) {
            return $this->repository->paginate($filters);
        }

        return $this->cache()->remember($cacheKey, $ttl, function () use ($filters): LengthAwarePaginator {
            return $this->repository->paginate($filters);
        });
    }

    /**
     * Return a single product by UUID (cached).
     */
    public function findProduct(string $id): ?Product
    {
        $ttl      = (int) config('inventory.cache.ttl', 3600);
        $cacheKey = self::SINGLE_CACHE_PREFIX . $id;

        if ($ttl === 0) {
            return $this->repository->findById($id);
        }

        return $this->cache()->remember($cacheKey, $ttl, function () use ($id): ?Product {
            return $this->repository->findById($id);
        });
    }

    /**
     * Return paginated low-stock products.
     *
     * @param  array<string, mixed> $filters
     * @return LengthAwarePaginator<Product>
     */
    public function listLowStockProducts(array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginateLowStock($filters);
    }

    // -------------------------------------------------------------------------
    // Write Operations
    // -------------------------------------------------------------------------

    /**
     * Create a new product and invalidate the product list cache.
     *
     * @param  array<string, mixed> $data
     */
    public function createProduct(array $data): Product
    {
        $product = $this->repository->create($data);

        $this->flushCache();

        Log::info('Product created.', [
            'product_id' => $product->id,
            'sku'        => $product->sku,
            'name'       => $product->name,
        ]);

        event(new ProductCreated($product));

        return $product;
    }

    /**
     * Update an existing product and invalidate relevant cache entries.
     *
     * @param  array<string, mixed> $data
     */
    public function updateProduct(Product $product, array $data): Product
    {
        $updated = $this->repository->update($product, $data);

        $this->flushCache();

        Log::info('Product updated.', [
            'product_id' => $updated->id,
            'sku'        => $updated->sku,
            'changes'    => array_keys($data),
        ]);

        event(new ProductUpdated($updated));

        return $updated;
    }

    /**
     * Soft-delete a product and flush all cached product data.
     */
    public function deleteProduct(Product $product): bool
    {
        $id  = $product->id;
        $sku = $product->sku;

        $result = $this->repository->delete($product);

        $this->flushCache();

        Log::info('Product deleted.', [
            'product_id' => $id,
            'sku'        => $sku,
        ]);

        event(new ProductDeleted($id, $sku));

        return $result;
    }

    // -------------------------------------------------------------------------
    // Stock Operations
    // -------------------------------------------------------------------------

    /**
     * Adjust stock for a product (increment or decrement).
     *
     * Dispatches StockThresholdReached when the resulting stock
     * falls at or below the product's low_stock_threshold.
     *
     * @param  'increment'|'decrement' $type
     * @throws InvalidArgumentException When type is invalid or decrement would go negative.
     */
    public function adjustStock(Product $product, string $type, int $quantity): Product
    {
        $updated = match ($type) {
            'increment' => $this->repository->incrementStock($product, $quantity),
            'decrement' => $this->repository->decrementStock($product, $quantity),
            default     => throw new InvalidArgumentException(
                "Invalid stock adjustment type '{$type}'. Must be 'increment' or 'decrement'."
            ),
        };

        $this->flushCache();

        Log::info('Stock adjusted.', [
            'product_id'     => $updated->id,
            'sku'            => $updated->sku,
            'type'           => $type,
            'quantity'       => $quantity,
            'stock_after'    => $updated->stock_quantity,
            'threshold'      => $updated->low_stock_threshold,
        ]);

        // Fire low-stock event when stock has hit or crossed the threshold
        if ($updated->isLowStock()) {
            event(new StockThresholdReached($updated));
        }

        return $updated;
    }

    // -------------------------------------------------------------------------
    // Cache Helpers
    // -------------------------------------------------------------------------

    /**
     * Flush ALL product-related cache entries by flushing the cache tag.
     *
     * Falls back to a keyless flush if the cache driver does not support tags.
     */
    private function flushCache(): void
    {
        try {
            Cache::tags([self::CACHE_TAG])->flush();
        } catch (\BadMethodCallException) {
            // Driver (e.g. file/database) doesn't support tags — clear all
            Cache::flush();
        }
    }

    /**
     * Return a tag-aware cache store instance.
     *
     * Uses the products tag so only product-related entries are invalidated
     * when we flush, leaving other cached data untouched.
     *
     * @return \Illuminate\Cache\TaggedCache|\Illuminate\Contracts\Cache\Repository
     */
    private function cache(): mixed
    {
        try {
            return Cache::tags([self::CACHE_TAG]);
        } catch (\BadMethodCallException) {
            return Cache::store();
        }
    }
}

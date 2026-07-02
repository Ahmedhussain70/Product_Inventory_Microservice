<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * ProductRepositoryInterface — contract for all product data-access operations.
 *
 * Implementations must handle all database interactions. No business logic
 * or caching should live here — those concerns belong in the Service layer.
 */
interface ProductRepositoryInterface
{
    /**
     * Return a paginated list of products with optional search, filter, and sort.
     *
     * @param  array{
     *     search?: string,
     *     status?: ProductStatus,
     *     sort_by?: string,
     *     sort_dir?: 'asc'|'desc',
     *     per_page?: int,
     * } $filters
     * @return LengthAwarePaginator<Product>
     */
    public function paginate(array $filters = []): LengthAwarePaginator;

    /**
     * Find a single product by its UUID.
     *
     * Returns null when the product does not exist or has been soft-deleted.
     */
    public function findById(string $id): ?Product;

    /**
     * Find a single product by SKU.
     */
    public function findBySku(string $sku): ?Product;

    /**
     * Persist a new product and return the created model.
     *
     * @param  array<string, mixed> $data
     */
    public function create(array $data): Product;

    /**
     * Update an existing product and return the refreshed model.
     *
     * @param  array<string, mixed> $data
     */
    public function update(Product $product, array $data): Product;

    /**
     * Soft-delete a product.
     */
    public function delete(Product $product): bool;

    /**
     * Increment the stock_quantity of a product by the given amount.
     *
     * @throws \RuntimeException When the increment would overflow the column limit.
     */
    public function incrementStock(Product $product, int $quantity): Product;

    /**
     * Decrement the stock_quantity of a product by the given amount.
     *
     * @throws \InvalidArgumentException When the decrement would result in negative stock.
     */
    public function decrementStock(Product $product, int $quantity): Product;

    /**
     * Return a paginated list of products where stock_quantity <= low_stock_threshold.
     *
     * @param  array{ per_page?: int } $filters
     * @return LengthAwarePaginator<Product>
     */
    public function paginateLowStock(array $filters = []): LengthAwarePaginator;
}

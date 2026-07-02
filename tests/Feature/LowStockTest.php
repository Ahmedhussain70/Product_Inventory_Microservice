<?php

declare(strict_types=1);

use App\Models\Product;

// ─────────────────────────────────────────────────────────────────────────────
// GET /api/v1/products/low-stock
// ─────────────────────────────────────────────────────────────────────────────

describe('GET /api/v1/products/low-stock', function (): void {

    it('returns only low-stock products', function (): void {
        // Low stock: stock_quantity <= low_stock_threshold
        Product::factory()->lowStock()->create([
            'stock_quantity'      => 5,
            'low_stock_threshold' => 10,
        ]);
        Product::factory()->lowStock()->create([
            'stock_quantity'      => 0,
            'low_stock_threshold' => 10,
        ]);

        // NOT low stock: stock_quantity > low_stock_threshold
        Product::factory()->active()->create([
            'stock_quantity'      => 50,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->getJson('/api/v1/products/low-stock');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);

        $data = $response->json('data');
        expect(count($data))->toBe(2);

        foreach ($data as $item) {
            expect($item['flags']['is_low_stock'])->toBeTrue();
        }
    });

    it('returns an empty list when no products are low on stock', function (): void {
        Product::factory()->count(5)->active()->create([
            'stock_quantity'      => 100,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->getJson('/api/v1/products/low-stock');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 0);

        expect($response->json('data'))->toBeEmpty();
    });

    it('excludes soft-deleted products from low-stock list', function (): void {
        $product = Product::factory()->lowStock()->create([
            'stock_quantity'      => 2,
            'low_stock_threshold' => 10,
        ]);
        $product->delete();

        $response = $this->getJson('/api/v1/products/low-stock');

        $response->assertOk();
        $data = $response->json('data');
        expect(collect($data)->pluck('id'))->not->toContain($product->id);
    });

    it('paginates low-stock products', function (): void {
        Product::factory()->count(25)->lowStock()->create([
            'stock_quantity'      => 3,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->getJson('/api/v1/products/low-stock?per_page=10&page=1');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.current_page', 1);

        expect(count($response->json('data')))->toBe(10);
    });

    it('sorts low-stock products by stock_quantity ascending by default', function (): void {
        Product::factory()->lowStock()->create(['stock_quantity' => 8,  'low_stock_threshold' => 10]);
        Product::factory()->lowStock()->create(['stock_quantity' => 2,  'low_stock_threshold' => 10]);
        Product::factory()->lowStock()->create(['stock_quantity' => 5,  'low_stock_threshold' => 10]);

        $response = $this->getJson('/api/v1/products/low-stock');

        $response->assertOk();
        $quantities = collect($response->json('data'))->pluck('stock_quantity')->toArray();
        expect($quantities)->toBe(collect($quantities)->sort()->values()->toArray());
    });

    it('only returns active products in low-stock list', function (): void {
        Product::factory()->create([
            'status'              => 'inactive',
            'stock_quantity'      => 1,
            'low_stock_threshold' => 10,
        ]);
        Product::factory()->create([
            'status'              => 'discontinued',
            'stock_quantity'      => 1,
            'low_stock_threshold' => 10,
        ]);
        Product::factory()->lowStock()->create([
            'stock_quantity'      => 1,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->getJson('/api/v1/products/low-stock');

        $response->assertOk();
        foreach ($response->json('data') as $item) {
            expect($item['status']['value'])->toBe('active');
        }
    });
});

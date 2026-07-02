<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Support\Str;

// ─────────────────────────────────────────────────────────────────────────────
// GET /api/v1/products
// ─────────────────────────────────────────────────────────────────────────────

describe('GET /api/v1/products', function (): void {

    it('returns a paginated list of products', function (): void {
        Product::factory()->count(20)->active()->create();

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                    'last_page',
                    'links' => ['first', 'last', 'prev', 'next'],
                ],
            ])
            ->assertJsonPath('success', true);
    });

    it('returns correct pagination meta', function (): void {
        Product::factory()->count(30)->active()->create();

        $response = $this->getJson('/api/v1/products?per_page=10&page=2');

        $response->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10);
    });

    it('searches products by name', function (): void {
        Product::factory()->create(['name' => 'Special Widget Alpha', 'status' => ProductStatus::Active->value]);
        Product::factory()->count(5)->active()->create();

        $response = $this->getJson('/api/v1/products?search=Special+Widget+Alpha');

        $response->assertOk();
        $data = $response->json('data');
        expect(count($data))->toBeGreaterThanOrEqual(1);
        expect($data[0]['name'])->toContain('Special Widget Alpha');
    });

    it('searches products by SKU', function (): void {
        Product::factory()->create(['sku' => 'TEST-FIND-9999', 'status' => ProductStatus::Active->value]);
        Product::factory()->count(5)->active()->create();

        $response = $this->getJson('/api/v1/products?search=TEST-FIND-9999');

        $response->assertOk();
        $data = $response->json('data');
        expect(collect($data)->pluck('sku'))->toContain('TEST-FIND-9999');
    });

    it('filters products by status', function (): void {
        Product::factory()->count(3)->active()->create();
        Product::factory()->count(2)->inactive()->create();

        $response = $this->getJson('/api/v1/products?status=inactive');

        $response->assertOk();
        $data = $response->json('data');
        foreach ($data as $item) {
            expect($item['status']['value'])->toBe('inactive');
        }
    });

    it('sorts products by price ascending', function (): void {
        Product::factory()->create(['price' => '99.99', 'status' => ProductStatus::Active->value]);
        Product::factory()->create(['price' => '9.99',  'status' => ProductStatus::Active->value]);
        Product::factory()->create(['price' => '49.99', 'status' => ProductStatus::Active->value]);

        $response = $this->getJson('/api/v1/products?sort_by=price&sort_dir=asc');

        $response->assertOk();
        $prices = collect($response->json('data'))->pluck('price')->toArray();
        expect($prices)->toBe(collect($prices)->sort()->values()->toArray());
    });

    it('rejects invalid status filter with 422', function (): void {
        $response = $this->getJson('/api/v1/products?status=invalid_status');

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed');
    });

    it('rejects invalid sort_by with 422', function (): void {
        $response = $this->getJson('/api/v1/products?sort_by=nonexistent_column');

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    });
});

// ─────────────────────────────────────────────────────────────────────────────
// GET /api/v1/products/{id}
// ─────────────────────────────────────────────────────────────────────────────

describe('GET /api/v1/products/{id}', function (): void {

    it('returns a single product by UUID', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.sku', $product->sku)
            ->assertJsonStructure([
                'data' => [
                    'id', 'sku', 'name', 'description', 'price',
                    'stock_quantity', 'low_stock_threshold',
                    'status' => ['value', 'label', 'color'],
                    'flags'  => ['is_low_stock', 'is_out_of_stock', 'is_available'],
                    'created_at', 'updated_at',
                ],
            ]);
    });

    it('returns 404 for a non-existent product', function (): void {
        $response = $this->getJson('/api/v1/products/' . Str::uuid());

        $response->assertNotFound()
            ->assertJsonPath('success', false);
    });

    it('returns 404 for a soft-deleted product', function (): void {
        $product = Product::factory()->active()->create();
        $product->delete();

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertNotFound();
    });
});

// ─────────────────────────────────────────────────────────────────────────────
// POST /api/v1/products
// ─────────────────────────────────────────────────────────────────────────────

describe('POST /api/v1/products', function (): void {

    it('creates a product and returns 201', function (): void {
        $payload = [
            'sku'            => 'TEST-CREATE-0001',
            'name'           => 'Test Product Alpha',
            'description'    => 'A test product.',
            'price'          => 29.99,
            'stock_quantity' => 100,
            'status'         => 'active',
        ];

        $response = $this->postJson('/api/v1/products', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sku', 'TEST-CREATE-0001')
            ->assertJsonPath('data.name', 'Test Product Alpha')
            ->assertJsonPath('data.status.value', 'active');

        $this->assertDatabaseHas('products', ['sku' => 'TEST-CREATE-0001']);
    });

    it('applies default status of active when not provided', function (): void {
        $payload = [
            'sku'            => 'TEST-DEFAULT-STATUS',
            'name'           => 'Default Status Product',
            'price'          => 10.00,
            'stock_quantity' => 50,
        ];

        $response = $this->postJson('/api/v1/products', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.status.value', 'active');
    });

    it('applies default low_stock_threshold when not provided', function (): void {
        $payload = [
            'sku'            => 'TEST-DEFAULT-THRESHOLD',
            'name'           => 'Default Threshold Product',
            'price'          => 10.00,
            'stock_quantity' => 50,
        ];

        $response = $this->postJson('/api/v1/products', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('products', [
            'sku'                 => 'TEST-DEFAULT-THRESHOLD',
            'low_stock_threshold' => config('inventory.low_stock.default_threshold', 10),
        ]);
    });

    it('fails with 422 when SKU is missing', function (): void {
        $response = $this->postJson('/api/v1/products', [
            'name'           => 'No SKU Product',
            'price'          => 10.00,
            'stock_quantity' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['errors' => ['sku']]);
    });

    it('fails with 422 when SKU is duplicate', function (): void {
        Product::factory()->create(['sku' => 'DUPE-SKU-0001']);

        $response = $this->postJson('/api/v1/products', [
            'sku'            => 'DUPE-SKU-0001',
            'name'           => 'Duplicate SKU Product',
            'price'          => 10.00,
            'stock_quantity' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['sku']]);
    });

    it('fails with 422 when price is zero or negative', function (): void {
        $response = $this->postJson('/api/v1/products', [
            'sku'            => 'TEST-BAD-PRICE',
            'name'           => 'Bad Price Product',
            'price'          => 0,
            'stock_quantity' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['price']]);
    });

    it('fails with 422 when stock_quantity is negative', function (): void {
        $response = $this->postJson('/api/v1/products', [
            'sku'            => 'TEST-NEG-STOCK',
            'name'           => 'Negative Stock Product',
            'price'          => 10.00,
            'stock_quantity' => -5,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['stock_quantity']]);
    });

    it('fails with 422 when status is invalid enum value', function (): void {
        $response = $this->postJson('/api/v1/products', [
            'sku'            => 'TEST-BAD-STATUS',
            'name'           => 'Bad Status Product',
            'price'          => 10.00,
            'stock_quantity' => 10,
            'status'         => 'purple',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['status']]);
    });
});

// ─────────────────────────────────────────────────────────────────────────────
// PUT /api/v1/products/{id}
// ─────────────────────────────────────────────────────────────────────────────

describe('PUT /api/v1/products/{id}', function (): void {

    it('updates a product successfully', function (): void {
        $product = Product::factory()->active()->create(['price' => 10.00]);

        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'name'  => 'Updated Name',
            'price' => 99.99,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.price', 99.99);

        $this->assertDatabaseHas('products', [
            'id'    => $product->id,
            'name'  => 'Updated Name',
            'price' => '99.99',
        ]);
    });

    it('allows updating SKU to the same value (self-update)', function (): void {
        $product = Product::factory()->active()->create(['sku' => 'SAME-SKU-0001']);

        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'sku'  => 'SAME-SKU-0001',
            'name' => 'Same SKU Updated',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.sku', 'SAME-SKU-0001');
    });

    it('returns 404 for a non-existent product', function (): void {
        $response = $this->putJson('/api/v1/products/' . Str::uuid(), [
            'name' => 'Ghost Product',
        ]);

        $response->assertNotFound();
    });

    it('fails with 422 when updated price is zero', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'price' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['price']]);
    });
});

// ─────────────────────────────────────────────────────────────────────────────
// DELETE /api/v1/products/{id}
// ─────────────────────────────────────────────────────────────────────────────

describe('DELETE /api/v1/products/{id}', function (): void {

    it('soft-deletes a product and returns 204', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response->assertNoContent();

        // Record should still exist in DB with deleted_at set
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        // But the API should now return 404
        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();
    });

    it('returns 404 when deleting a non-existent product', function (): void {
        $response = $this->deleteJson('/api/v1/products/' . Str::uuid());

        $response->assertNotFound();
    });
});

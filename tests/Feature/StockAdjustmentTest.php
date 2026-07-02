<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Models\Product;

// ─────────────────────────────────────────────────────────────────────────────
// POST /api/v1/products/{id}/stock — Stock Adjustment Tests
// ─────────────────────────────────────────────────────────────────────────────

describe('POST /api/v1/products/{id}/stock — increment', function (): void {

    it('increments stock successfully', function (): void {
        $product = Product::factory()->active()->create(['stock_quantity' => 50]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'increment',
            'quantity' => 10,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stock_quantity', 60)
            ->assertJsonPath('message', 'Stock adjusted successfully.');

        $this->assertDatabaseHas('products', [
            'id'             => $product->id,
            'stock_quantity' => 60,
        ]);
    });

    it('increments stock from zero', function (): void {
        $product = Product::factory()->active()->outOfStock()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'increment',
            'quantity' => 25,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock_quantity', 25);
    });
});

describe('POST /api/v1/products/{id}/stock — decrement', function (): void {

    it('decrements stock successfully', function (): void {
        $product = Product::factory()->active()->create(['stock_quantity' => 100]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 30,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock_quantity', 70);

        $this->assertDatabaseHas('products', [
            'id'             => $product->id,
            'stock_quantity' => 70,
        ]);
    });

    it('decrements stock to exactly zero', function (): void {
        $product = Product::factory()->active()->create(['stock_quantity' => 5]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 5,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock_quantity', 0);
    });

    it('prevents decrement below zero — returns 400', function (): void {
        $product = Product::factory()->active()->create(['stock_quantity' => 3]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 10,
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('success', false);

        // Stock must not have changed
        $this->assertDatabaseHas('products', [
            'id'             => $product->id,
            'stock_quantity' => 3,
        ]);
    });

    it('prevents decrement when stock is already zero — returns 400', function (): void {
        $product = Product::factory()->active()->outOfStock()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 1,
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    });
});

describe('POST /api/v1/products/{id}/stock — validation', function (): void {

    it('fails with 422 when type is missing', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'quantity' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['type']]);
    });

    it('fails with 422 when type is invalid', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'multiply',
            'quantity' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['type']]);
    });

    it('fails with 422 when quantity is zero', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'increment',
            'quantity' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['quantity']]);
    });

    it('fails with 422 when quantity is negative', function (): void {
        $product = Product::factory()->active()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => -5,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['quantity']]);
    });

    it('returns 404 for stock adjustment on non-existent product', function (): void {
        $response = $this->postJson('/api/v1/products/' . \Illuminate\Support\Str::uuid() . '/stock', [
            'type'     => 'increment',
            'quantity' => 5,
        ]);

        $response->assertNotFound()
            ->assertJsonPath('success', false);
    });
});

describe('POST /api/v1/products/{id}/stock — low-stock event', function (): void {

    it('returns low stock flag when stock falls to threshold', function (): void {
        $product = Product::factory()->active()->create([
            'stock_quantity'      => 15,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 6,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock_quantity', 9)
            ->assertJsonPath('data.flags.is_low_stock', true);
    });

    it('does not mark as low stock when stock remains above threshold', function (): void {
        $product = Product::factory()->active()->create([
            'stock_quantity'      => 50,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 5,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.flags.is_low_stock', false);
    });
});

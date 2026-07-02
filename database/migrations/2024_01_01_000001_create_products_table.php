<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Create products table.
 *
 * Creates the core products table with UUID primary key,
 * all inventory fields, status enum, soft-deletes, and
 * performance-critical indexes.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            // Primary key — UUID v4
            $table->uuid('id')->primary();

            // Core fields
            $table->string('sku', 100)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();

            // Financial
            $table->decimal('price', 12, 2)->unsigned();

            // Inventory
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(10);

            // Status — stored as string for readability; validated at app layer
            $table->string('status', 20)->default('active')->index();

            // Timestamps & soft-deletes
            $table->timestamps();
            $table->softDeletes();

            // Composite index for low-stock queries
            $table->index(['stock_quantity', 'low_stock_threshold'], 'idx_products_stock_threshold');

            // Index for common sort operations
            $table->index(['name', 'created_at'], 'idx_products_name_created');
            $table->index('price', 'idx_products_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

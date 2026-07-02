<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ProductSeeder — seeds the products table with realistic demo data.
 *
 * Creates:
 *  - 30 active products (varied stock levels)
 *  - 10 inactive products
 *  - 5  discontinued products
 *  - 5  low-stock active products (to demonstrate low-stock endpoint)
 */
final class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding products...');

        DB::transaction(function (): void {
            // 30 active products with varied stock
            Product::factory()
                ->count(30)
                ->active()
                ->create();

            // 10 inactive products
            Product::factory()
                ->count(10)
                ->inactive()
                ->create();

            // 5 discontinued products
            Product::factory()
                ->count(5)
                ->discontinued()
                ->create();

            // 5 low-stock active products (stock <= threshold)
            Product::factory()
                ->count(5)
                ->active()
                ->lowStock()
                ->create();
        });

        $this->command->info('✓ Seeded 50 products successfully.');
    }
}

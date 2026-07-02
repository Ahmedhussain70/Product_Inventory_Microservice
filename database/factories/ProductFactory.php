<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * ProductFactory — generates realistic product data for testing and seeding.
 *
 * @extends Factory<Product>
 */
final class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Product>
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['ELEC', 'CLTH', 'FOOD', 'HOME', 'SPRT', 'TOYS', 'BOOK', 'TECH'];

        return [
            'id'                  => $this->faker->uuid(),
            'sku'                 => strtoupper($this->faker->randomElement($categories))
                                     . '-'
                                     . strtoupper(Str::random(4))
                                     . '-'
                                     . $this->faker->numberBetween(1000, 9999),
            'name'                => $this->faker->words(
                $this->faker->numberBetween(2, 5),
                asText: true
            ),
            'description'         => $this->faker->optional(0.8)->paragraph(),
            'price'               => $this->faker->randomFloat(2, 0.99, 9999.99),
            'stock_quantity'      => $this->faker->numberBetween(0, 500),
            'low_stock_threshold' => $this->faker->numberBetween(5, 25),
            'status'              => $this->faker->randomElement(ProductStatus::cases())->value,
        ];
    }

    /**
     * State: active product.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductStatus::Active->value,
        ]);
    }

    /**
     * State: inactive product.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductStatus::Inactive->value,
        ]);
    }

    /**
     * State: discontinued product.
     */
    public function discontinued(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductStatus::Discontinued->value,
        ]);
    }

    /**
     * State: low-stock product (stock_quantity <= low_stock_threshold).
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_quantity'      => $this->faker->numberBetween(0, 5),
            'low_stock_threshold' => $this->faker->numberBetween(10, 20),
        ]);
    }

    /**
     * State: out-of-stock product.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_quantity' => 0,
        ]);
    }

    /**
     * State: product with a specific SKU prefix.
     */
    public function withSku(string $sku): static
    {
        return $this->state(fn (array $attributes): array => [
            'sku' => $sku,
        ]);
    }
}

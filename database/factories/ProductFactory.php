<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'created_by' => User::factory(),
            'sku' => 'SKU-'.fake()->unique()->numberBetween(10000, 99999),
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['Hardware', 'Networking', 'Accessories', 'Office Supplies', 'Software']),
            'description' => fake()->optional(0.6)->sentence(),
            'unit' => fake()->randomElement(['pcs', 'box', 'license']),
            'unit_price' => fake()->randomFloat(2, 250, 45000),
            'tax_rate' => fake()->randomElement([0, 5, 12, 18, 28]),
            'stock_quantity' => fake()->numberBetween(15, 150),
            'low_stock_threshold' => 10,
            'is_active' => true,
        ];
    }

    public function lowStock(int $quantity = 3): static
    {
        return $this->state(fn () => [
            'stock_quantity' => $quantity,
            'low_stock_threshold' => 10,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
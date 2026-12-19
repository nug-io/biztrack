<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'type' => Transaction::TYPE_SALE,
            'category' => Transaction::TYPE_SALE,
            'item_name' => fake()->words(2, true),
            'cost_price' => fake()->numberBetween(1000, 100000),
            'selling_price' => fake()->numberBetween(100000, 200000),
            'amount' => null,
        ];
    }

    public function sale(): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_SALE,
            'category' => Transaction::TYPE_SALE,
            'cost_price' => 10000,
            'selling_price' => 15000,
            'amount' => null,
        ]);
    }

    public function expense(string $category = Transaction::TYPE_OPERATIONAL): static
    {
        return $this->state(fn () => [
            'type' => $category,
            'category' => $category,
            'cost_price' => null,
            'selling_price' => null,
            'amount' => 5000,
        ]);
    }
}
<?php

namespace Database\Factories;

use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Receipt>
 */
class ReceiptFactory extends Factory
{
    protected $model = Receipt::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'filename' => fake()->uuid() . '.jpg',
            'merchant' => fake()->randomElement(['BILLA', 'SPAR', 'HOFER', 'LIDL', 'MERKUR']),
            'total_amount' => fake()->numberBetween(100, 50000), // 1.00 to 500.00 in cents
            'receipt_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'data' => [
                'Merchant' => fake()->randomElement(['BILLA', 'SPAR', 'HOFER']),
                'Date' => fake()->date('d.m.Y'),
                'Total' => fake()->randomFloat(2, 1, 500),
            ],
            'status' => fake()->randomElement([1, 2, 3]),
            'owner_id' => User::factory(),
        ];
    }
}

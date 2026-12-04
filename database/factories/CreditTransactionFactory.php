<?php

namespace Database\Factories;

use App\Enums\CreditTransactionType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CreditTransaction>
 */
class CreditTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(10, 100);

        return [
            'user_id' => User::factory(),
            'type' => CreditTransactionType::PackPurchase,
            'plan_amount' => 0,
            'purchased_amount' => $amount,
            'plan_balance_after' => 0,
            'purchased_balance_after' => $amount,
            'reference' => null,
            'description' => 'Credit pack',
        ];
    }

    /**
     * Indicate that the transaction spent credits.
     */
    public function spend(int $credits = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CreditTransactionType::Spend,
            'plan_amount' => -$credits,
            'purchased_amount' => 0,
            'description' => 'Illustration',
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory()->sent(),
            'recorded_by' => User::factory(),
            'payment_number' => 'PAY-'.now()->year.'-'.fake()->unique()->numberBetween(10000, 99999),
            'amount' => fake()->randomFloat(2, 500, 20000),
            'payment_date' => now()->toDateString(),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'reference_number' => strtoupper(fake()->bothify('REF########')),
            'status' => PaymentStatus::Completed,
            'notes' => null,
            'voided_at' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Voided,
            'voided_at' => now(),
        ]);
    }
}
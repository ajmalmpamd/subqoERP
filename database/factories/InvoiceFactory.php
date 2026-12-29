<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 1000, 50000);
        $discount = 0.00;
        $tax = round($subtotal * 0.18, 2);
        $total = round($subtotal - $discount + $tax, 2);

        return [
            'invoice_number' => 'INV-'.now()->year.'-'.fake()->unique()->numberBetween(10000, 99999),
            'customer_id' => Customer::factory(),
            'created_by' => User::factory(),
            'approved_by' => null,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => InvoiceStatus::Draft,
            'currency' => 'INR',
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'amount_paid' => 0.00,
            'balance_due' => $total,
            'notes' => null,
            'paid_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn () => ['status' => InvoiceStatus::Sent]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => InvoiceStatus::Sent,
            'invoice_date' => now()->subDays(45)->toDateString(),
            'due_date' => now()->subDays(15)->toDateString(),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Paid,
            'amount_paid' => $attributes['total_amount'],
            'balance_due' => 0.00,
            'paid_at' => now(),
        ]);
    }

    public function partiallyPaid(float $paidAmount): static
    {
        return $this->state(function (array $attributes) use ($paidAmount) {
            $paid = round(min($paidAmount, (float) $attributes['total_amount']), 2);

            return [
                'status' => InvoiceStatus::PartiallyPaid,
                'amount_paid' => $paid,
                'balance_due' => round((float) $attributes['total_amount'] - $paid, 2),
            ];
        });
    }
}
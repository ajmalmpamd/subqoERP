<?php

namespace Database\Factories;

use App\Enums\ApprovalRequestStatus;
use App\Models\Customer;
use App\Models\InvoiceApprovalRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceApprovalRequest>
 */
class InvoiceApprovalRequestFactory extends Factory
{
    protected $model = InvoiceApprovalRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $product = Product::factory()->create();
        $qty = fake()->numberBetween(1, 3);
        $unitPrice = (float) $product->unit_price;
        $taxRate = (float) $product->tax_rate;
        $subtotal = round($qty * $unitPrice, 2);
        $tax = round($subtotal * ($taxRate / 100), 2);
        $total = round($subtotal + $tax, 2);

        return [
            'request_number' => 'APR-'.now()->year.'-'.fake()->unique()->numberBetween(10000, 99999),
            'conversation_id' => null,
            'ai_message_id' => null,
            'customer_id' => Customer::factory(),
            'requested_by' => User::factory(),
            'reviewed_by' => null,
            'created_invoice_id' => null,
            'proposed_items' => [
                [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'product_name' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'discount_amount' => '0.00',
                    'tax_rate' => number_format($taxRate, 2, '.', ''),
                    'tax_amount' => number_format($tax, 2, '.', ''),
                    'line_subtotal' => number_format($subtotal, 2, '.', ''),
                    'line_total' => number_format($total, 2, '.', ''),
                ],
            ],
            'currency' => 'INR',
            'proposed_subtotal' => $subtotal,
            'proposed_discount' => 0.00,
            'proposed_tax' => $tax,
            'proposed_total' => $total,
            'due_date' => now()->addDays(30)->toDateString(),
            'notes' => 'Prepared by AI assistant — awaiting human approval.',
            'status' => ApprovalRequestStatus::Pending,
            'decision_note' => null,
            'expires_at' => now()->addDays(7),
            'reviewed_at' => null,
        ];
    }

    public function rejected(string $reason = 'Pricing needs update'): static
    {
        return $this->state(fn () => [
            'status' => ApprovalRequestStatus::Rejected,
            'decision_note' => $reason,
            'reviewed_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => ApprovalRequestStatus::Pending,
            'expires_at' => now()->subDay(),
        ]);
    }
}
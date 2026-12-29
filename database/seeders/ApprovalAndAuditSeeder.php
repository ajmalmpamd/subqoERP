<?php

namespace Database\Seeders;

use App\Enums\ApprovalRequestStatus;
use App\Models\AiConversation;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\InvoiceApprovalRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ApprovalAndAuditSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->firstOrFail();
        $customer = Customer::query()->where('customer_code', 'CUST-0001')->first();
        $product = Product::query()->where('sku', 'PRD-KB-001')->first();

        if (! $customer || ! $product) {
            return;
        }

        $conversation = AiConversation::query()->first();

        $qty = 2;
        $unitPrice = (float) $product->unit_price;
        $taxRate = (float) $product->tax_rate;
        $subtotal = round($qty * $unitPrice, 2);
        $tax = round($subtotal * ($taxRate / 100), 2);
        $total = round($subtotal + $tax, 2);

        $approval = InvoiceApprovalRequest::query()->updateOrCreate(
            ['request_number' => 'APR-2026-0001'],
            [
                'conversation_id' => $conversation?->id,
                'ai_message_id' => $conversation?->messages()->latest('id')->value('id'),
                'customer_id' => $customer->id,
                'requested_by' => $owner->id,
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
                'notes' => 'Draft prepared by AI for Sharma Traders (2x Mechanical Keyboard Pro).',
                'status' => ApprovalRequestStatus::Pending,
                'expires_at' => now()->addDays(7),
            ]
        );

        AuditLog::query()->firstOrCreate(
            [
                'action' => 'invoice_approval.created',
                'auditable_type' => InvoiceApprovalRequest::class,
                'auditable_id' => $approval->id,
            ],
            [
                'user_id' => $owner->id,
                'old_values' => null,
                'new_values' => [
                    'request_number' => $approval->request_number,
                    'status' => ApprovalRequestStatus::Pending->value,
                    'proposed_total' => number_format($total, 2, '.', ''),
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder',
                'created_at' => now(),
            ]
        );
    }
}
<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        if (Customer::query()->count() === 0) {
            $this->call(CustomerSeeder::class);
        }

        if (Product::query()->count() === 0) {
            $this->call(ProductSeeder::class);
        }

        $owner = User::query()->firstOrFail();
        $customers = Customer::query()->whereIn('customer_code', ['CUST-0001', 'CUST-0002', 'CUST-0003'])->get()->keyBy('customer_code');
        $products = Product::query()->whereIn('sku', ['PRD-KB-001', 'PRD-MN-002', 'PRD-RT-003', 'PRD-MS-004', 'PRD-PR-005'])->get()->keyBy('sku');

        if ($customers->count() < 3 || $products->count() < 5) {
            return;
        }

        $definitions = [
            [
                'invoice_number' => 'INV-2026-0001',
                'customer_code' => 'CUST-0001',
                'invoice_date' => now()->subDays(40)->toDateString(),
                'due_date' => now()->subDays(10)->toDateString(),
                'status' => InvoiceStatus::Paid,
                'paid_ratio' => 1.0,
                'paid_at' => now()->subDays(12),
                'notes' => 'Thank you for your business.',
                'items' => [
                    ['sku' => 'PRD-KB-001', 'qty' => 5, 'discount' => 0.00],
                    ['sku' => 'PRD-MS-004', 'qty' => 5, 'discount' => 500.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0002',
                'customer_code' => 'CUST-0002',
                'invoice_date' => now()->subDays(45)->toDateString(),
                'due_date' => now()->subDays(15)->toDateString(),
                'status' => InvoiceStatus::PartiallyPaid,
                'paid_ratio' => 0.5,
                'paid_at' => null,
                'notes' => 'Balance due on receipt.',
                'items' => [
                    ['sku' => 'PRD-MN-002', 'qty' => 2, 'discount' => 1000.00],
                    ['sku' => 'PRD-RT-003', 'qty' => 1, 'discount' => 0.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0003',
                'customer_code' => 'CUST-0003',
                'invoice_date' => now()->subDays(25)->toDateString(),
                'due_date' => now()->subDays(10)->toDateString(),
                'status' => InvoiceStatus::Sent,
                'paid_ratio' => 0.0,
                'paid_at' => null,
                'notes' => 'Overdue payment reminder pending.',
                'items' => [
                    ['sku' => 'PRD-PR-005', 'qty' => 1, 'discount' => 0.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0004',
                'customer_code' => 'CUST-0001',
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'status' => InvoiceStatus::Draft,
                'paid_ratio' => 0.0,
                'paid_at' => null,
                'notes' => 'Draft awaiting review.',
                'items' => [
                    ['sku' => 'PRD-RT-003', 'qty' => 3, 'discount' => 0.00],
                ],
            ],
        ];

        foreach ($definitions as $def) {
            if (Invoice::query()->where('invoice_number', $def['invoice_number'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($def, $owner, $customers, $products) {
                $subtotal = 0.00;
                $discountTotal = 0.00;
                $taxTotal = 0.00;
                $lineRows = [];

                foreach ($def['items'] as $entry) {
                    $product = $products[$entry['sku']];
                    $qty = (int) $entry['qty'];
                    $unitPrice = (float) $product->unit_price;
                    $discount = (float) $entry['discount'];
                    $taxRate = (float) $product->tax_rate;

                    $lineSubtotal = round($qty * $unitPrice, 2);
                    $taxable = round($lineSubtotal - $discount, 2);
                    $taxAmount = round($taxable * ($taxRate / 100), 2);
                    $lineTotal = round($taxable + $taxAmount, 2);

                    $subtotal += $lineSubtotal;
                    $discountTotal += $discount;
                    $taxTotal += $taxAmount;

                    $lineRows[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'discount_amount' => $discount,
                        'tax_rate' => $taxRate,
                        'tax_amount' => $taxAmount,
                        'line_subtotal' => $lineSubtotal,
                        'line_total' => $lineTotal,
                    ];
                }

                $grandTotal = round($subtotal - $discountTotal + $taxTotal, 2);
                $amountPaid = round($grandTotal * $def['paid_ratio'], 2);
                $balanceDue = round($grandTotal - $amountPaid, 2);

                $invoice = Invoice::query()->create([
                    'invoice_number' => $def['invoice_number'],
                    'customer_id' => $customers[$def['customer_code']]->id,
                    'created_by' => $owner->id,
                    'approved_by' => $def['status'] === InvoiceStatus::Draft ? null : $owner->id,
                    'invoice_date' => $def['invoice_date'],
                    'due_date' => $def['due_date'],
                    'status' => $def['status'],
                    'currency' => 'INR',
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountTotal,
                    'tax_amount' => $taxTotal,
                    'total_amount' => $grandTotal,
                    'amount_paid' => $amountPaid,
                    'balance_due' => $balanceDue,
                    'notes' => $def['notes'],
                    'paid_at' => $def['paid_at'],
                ]);

                $invoice->items()->createMany($lineRows);
            });
        }
    }
}
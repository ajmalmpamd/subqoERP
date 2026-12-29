<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    protected $model = InvoiceItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $product = Product::factory()->create();
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = (float) $product->unit_price;
        $discount = 0.00;
        $taxRate = (float) $product->tax_rate;
        $lineSubtotal = round($quantity * $unitPrice, 2);
        $taxAmount = round(($lineSubtotal - $discount) * ($taxRate / 100), 2);
        $lineTotal = round(($lineSubtotal - $discount) + $taxAmount, 2);

        return [
            'invoice_id' => Invoice::factory(),
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'description' => null,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => $discount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'line_subtotal' => $lineSubtotal,
            'line_total' => $lineTotal,
        ];
    }
}
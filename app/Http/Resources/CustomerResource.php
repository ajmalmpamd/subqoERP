<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Customer */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attributes = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'customer_code' => $this->customer_code,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'tax_number' => $this->tax_number,
            'billing_address' => $this->billing_address,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'payment_terms_days' => $this->payment_terms_days,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
            'created_by' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'role' => $this->creator->role->value,
            ]),
            'financial_summary' => $this->when(
                array_key_exists('total_invoices_count', $attributes),
                fn () => [
                    'currency' => 'INR',
                    'total_invoices_count' => (int) ($this->total_invoices_count ?? 0),
                    'overdue_invoices_count' => (int) ($this->overdue_invoices_count ?? 0),
                    'total_billed' => number_format((float) ($this->total_billed ?? 0), 2, '.', ''),
                    'total_paid' => number_format((float) ($this->total_paid ?? 0), 2, '.', ''),
                    'total_balance_due' => number_format((float) ($this->total_balance_due ?? 0), 2, '.', ''),
                ]
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
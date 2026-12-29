<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        if (Invoice::query()->count() === 0) {
            $this->call(InvoiceSeeder::class);
        }

        $owner = User::query()->firstOrFail();

        $paidInvoice = Invoice::query()->where('invoice_number', 'INV-2026-0001')->first();
        $partialInvoice = Invoice::query()->where('invoice_number', 'INV-2026-0002')->first();

        if ($paidInvoice) {
            Payment::query()->updateOrCreate(
                ['payment_number' => 'PAY-2026-0001'],
                [
                    'invoice_id' => $paidInvoice->id,
                    'recorded_by' => $owner->id,
                    'amount' => $paidInvoice->amount_paid,
                    'payment_date' => now()->subDays(12)->toDateString(),
                    'payment_method' => PaymentMethod::BankTransfer,
                    'reference_number' => 'NEFT2026120001',
                    'status' => PaymentStatus::Completed,
                    'notes' => 'Full settlement received.',
                ]
            );
        }

        if ($partialInvoice) {
            Payment::query()->updateOrCreate(
                ['payment_number' => 'PAY-2026-0002'],
                [
                    'invoice_id' => $partialInvoice->id,
                    'recorded_by' => $owner->id,
                    'amount' => $partialInvoice->amount_paid,
                    'payment_date' => now()->subDays(20)->toDateString(),
                    'payment_method' => PaymentMethod::Upi,
                    'reference_number' => 'UPI2026120002',
                    'status' => PaymentStatus::Completed,
                    'notes' => '50% advance payment received.',
                ]
            );
        }
    }
}
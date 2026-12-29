<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->foreignId('conversation_id')
                ->nullable()
                ->constrained('ai_conversations')
                ->nullOnDelete();
            $table->foreignId('ai_message_id')
                ->nullable()
                ->constrained('ai_messages')
                ->nullOnDelete();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('created_invoice_id')
                ->nullable()
                ->unique()
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->json('proposed_items');
            $table->char('currency', 3)->default('INR');
            $table->decimal('proposed_subtotal', 12, 2);
            $table->decimal('proposed_discount', 12, 2)->default(0.00);
            $table->decimal('proposed_tax', 12, 2)->default(0.00);
            $table->decimal('proposed_total', 12, 2);
            $table->date('due_date');
            $table->text('notes')->nullable();

            $table->string('status', 20)->default('pending');
            $table->text('decision_note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['requested_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_approval_requests');
    }
};
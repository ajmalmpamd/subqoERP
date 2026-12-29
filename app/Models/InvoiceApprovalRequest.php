<?php

namespace App\Models;

use App\Enums\ApprovalRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class InvoiceApprovalRequest extends Model
{
    /** @use HasFactory<\Database\Factories\InvoiceApprovalRequestFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'request_number',
        'conversation_id',
        'ai_message_id',
        'customer_id',
        'requested_by',
        'reviewed_by',
        'created_invoice_id',
        'proposed_items',
        'currency',
        'proposed_subtotal',
        'proposed_discount',
        'proposed_tax',
        'proposed_total',
        'due_date',
        'notes',
        'status',
        'decision_note',
        'expires_at',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposed_items' => 'array',
            'proposed_subtotal' => 'decimal:2',
            'proposed_discount' => 'decimal:2',
            'proposed_tax' => 'decimal:2',
            'proposed_total' => 'decimal:2',
            'due_date' => 'date',
            'status' => ApprovalRequestStatus::class,
            'expires_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'ai_message_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'created_invoice_id');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query
            ->where('status', ApprovalRequestStatus::Pending->value)
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ApprovalRequestStatus::Approved->value);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', ApprovalRequestStatus::Rejected->value);
    }

    public function isExpired(): bool
    {
        if ($this->status === ApprovalRequestStatus::Expired) {
            return true;
        }

        return $this->status === ApprovalRequestStatus::Pending
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function canBeReviewed(): bool
    {
        return $this->status === ApprovalRequestStatus::Pending && ! $this->isExpired();
    }
}
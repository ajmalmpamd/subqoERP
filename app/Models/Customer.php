<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'created_by',
        'customer_code',
        'name',
        'email',
        'phone',
        'tax_number',
        'billing_address',
        'city',
        'state',
        'country',
        'payment_terms_days',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_terms_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function approvalRequests(): HasMany
    {
        return $this->hasMany(InvoiceApprovalRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('customer_code', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('tax_number', 'like', "%{$term}%");
        });
    }

        public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                filled($filters['search'] ?? null),
                fn (Builder $q) => $q->search($filters['search'])
            )
            ->when(
                filled($filters['name'] ?? null),
                fn (Builder $q) => $q->where('name', 'like', '%'.$this->escapeLike($filters['name']).'%')
            )
            ->when(
                filled($filters['phone'] ?? null),
                fn (Builder $q) => $q->where('phone', 'like', '%'.$this->escapeLike($filters['phone']).'%')
            )
            ->when(
                filled($filters['email'] ?? null),
                fn (Builder $q) => $q->where('email', 'like', '%'.$this->escapeLike($filters['email']).'%')
            )
            ->when(
                array_key_exists('is_active', $filters) && $filters['is_active'] !== null,
                fn (Builder $q) => $q->where('is_active', (bool) $filters['is_active'])
            );
    }

    private function escapeLike(string $value): string
    {
        return addcslashes(trim($value), '%_\\');
    }
}
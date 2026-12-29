<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerService
{
    private const ALLOWED_SORTS = ['name', 'customer_code', 'email', 'created_at'];

    /**
     * Paginate customers with ownership scoping and safe filtering.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $sortBy = in_array($filters['sort_by'] ?? '', self::ALLOWED_SORTS, true)
            ? $filters['sort_by']
            : 'name';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        return Customer::query()
            ->with('creator:id,name,email,role')
            ->when(
                ! $user->isAdmin() && ! $user->isManager(),
                fn (Builder $q) => $q->where('created_by', $user->id)
            )
            ->filter($filters)
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Load a customer with creator info and financial summary aggregates.
     */
    public function loadDetails(Customer $customer): Customer
    {
        $billableFilter = fn (Builder $q) => $q->whereNotIn('status', [
            InvoiceStatus::Draft->value,
            InvoiceStatus::Cancelled->value,
        ]);

        return $customer
            ->loadMissing('creator:id,name,email,role')
            ->loadCount([
                'invoices as total_invoices_count',
                'invoices as overdue_invoices_count' => fn (Builder $q) => $q->overdue(),
            ])
            ->loadSum(['invoices as total_billed' => $billableFilter], 'total_amount')
            ->loadSum(['invoices as total_paid' => $billableFilter], 'amount_paid')
            ->loadSum(['invoices as total_balance_due' => $billableFilter], 'balance_due');
    }
}
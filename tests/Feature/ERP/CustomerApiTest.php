<?php

namespace Tests\Feature\ERP;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/customers')
            ->assertUnauthorized();
    }

    public function test_admin_can_list_paginate_and_search_customers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        Customer::factory()->create([
            'created_by' => $admin->id,
            'name' => 'Sharma Traders Pvt Ltd',
            'phone' => '+91 9820011111',
            'email' => 'billing@sharmatraders.example',
        ]);
        Customer::factory()->create([
            'created_by' => $admin->id,
            'name' => 'Deccan Tech Solutions',
            'phone' => '+91 9845022222',
            'email' => 'accounts@deccantech.example',
        ]);

        Sanctum::actingAs($admin);

        // Pagination
        $this->getJson('/api/v1/customers?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1);

        // Search by name
        $this->getJson('/api/v1/customers?name=Sharma')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Sharma Traders Pvt Ltd');

        // Search by phone
        $this->getJson('/api/v1/customers?phone=98450')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Deccan Tech Solutions');

        // Search by partial email
        $this->getJson('/api/v1/customers?email=sharmatraders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'billing@sharmatraders.example');
    }

    public function test_staff_only_sees_own_customers_and_cannot_view_others(): void
    {
        $staffA = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
        $staffB = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);

        $ownCustomer = Customer::factory()->create(['created_by' => $staffA->id]);
        $otherCustomer = Customer::factory()->create(['created_by' => $staffB->id]);

        Sanctum::actingAs($staffA);

        $this->getJson('/api/v1/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownCustomer->id);

        $this->getJson("/api/v1/customers/{$otherCustomer->id}")
            ->assertForbidden();
    }

    public function test_manager_can_view_customer_details_with_financial_summary(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
        $manager = User::factory()->create(['role' => UserRole::Manager, 'is_active' => true]);
        $customer = Customer::factory()->create(['created_by' => $staff->id]);

        Invoice::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'status' => InvoiceStatus::Sent,
            'due_date' => now()->subDays(10)->toDateString(),
            'total_amount' => 10000.00,
            'amount_paid' => 4000.00,
            'balance_due' => 6000.00,
        ]);

        Sanctum::actingAs($manager);

        $this->getJson("/api/v1/customers/{$customer->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.financial_summary.total_invoices_count', 1)
            ->assertJsonPath('data.financial_summary.overdue_invoices_count', 1)
            ->assertJsonPath('data.financial_summary.total_billed', '10000.00')
            ->assertJsonPath('data.financial_summary.total_paid', '4000.00')
            ->assertJsonPath('data.financial_summary.total_balance_due', '6000.00');
    }

    public function test_inactive_user_is_forbidden(): void
    {
        $inactive = User::factory()->create(['role' => UserRole::Admin, 'is_active' => false]);
        Sanctum::actingAs($inactive);

        $this->getJson('/api/v1/customers')->assertForbidden();
    }

    public function test_invalid_query_parameters_return_422(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/customers?per_page=500&sort_by=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort_by']);
    }
}
<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->first() ?? User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $samples = [
            [
                'customer_code' => 'CUST-0001',
                'name' => 'Sharma Traders Pvt Ltd',
                'email' => 'billing@sharmatraders.example',
                'phone' => '+91 9820011111',
                'tax_number' => '27AABCS1429B1ZB',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'payment_terms_days' => 30,
            ],
            [
                'customer_code' => 'CUST-0002',
                'name' => 'Deccan Tech Solutions',
                'email' => 'accounts@deccantech.example',
                'phone' => '+91 9845022222',
                'tax_number' => '29AABCD2345E1Z5',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'payment_terms_days' => 15,
            ],
            [
                'customer_code' => 'CUST-0003',
                'name' => 'Patel Industrial Supplies',
                'email' => 'finance@patelindustrial.example',
                'phone' => '+91 9898033333',
                'tax_number' => '24AABCP6789K1Z2',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'payment_terms_days' => 45,
            ],
        ];

        foreach ($samples as $data) {
            Customer::query()->updateOrCreate(
                ['customer_code' => $data['customer_code']],
                [...$data, 'created_by' => $owner->id, 'country' => 'India', 'is_active' => true]
            );
        }

        // Add 7 extra demo customers only if fewer than 10 exist (keeps seeder idempotent)
        $remaining = max(0, 10 - Customer::query()->count());
        if ($remaining > 0) {
            Customer::factory()
                ->count($remaining)
                ->for($owner, 'creator')
                ->create();
        }
    }
}
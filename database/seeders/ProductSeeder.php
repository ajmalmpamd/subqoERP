<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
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
                'sku' => 'PRD-KB-001',
                'name' => 'Mechanical Keyboard Pro',
                'category' => 'Accessories',
                'unit' => 'pcs',
                'unit_price' => 3499.00,
                'tax_rate' => 18.00,
                'stock_quantity' => 45,
                'low_stock_threshold' => 10,
            ],
            [
                'sku' => 'PRD-MN-002',
                'name' => '27-inch IPS Business Monitor',
                'category' => 'Hardware',
                'unit' => 'pcs',
                'unit_price' => 18500.00,
                'tax_rate' => 18.00,
                'stock_quantity' => 6,
                'low_stock_threshold' => 10,
            ],
            [
                'sku' => 'PRD-RT-003',
                'name' => 'Dual-Band Wi-Fi 6 Router',
                'category' => 'Networking',
                'unit' => 'pcs',
                'unit_price' => 6200.00,
                'tax_rate' => 18.00,
                'stock_quantity' => 28,
                'low_stock_threshold' => 8,
            ],
            [
                'sku' => 'PRD-MS-004',
                'name' => 'Wireless Ergonomic Mouse',
                'category' => 'Accessories',
                'unit' => 'pcs',
                'unit_price' => 1299.00,
                'tax_rate' => 18.00,
                'stock_quantity' => 4,
                'low_stock_threshold' => 15,
            ],
            [
                'sku' => 'PRD-PR-005',
                'name' => 'Monochrome Laser Printer',
                'category' => 'Office Supplies',
                'unit' => 'pcs',
                'unit_price' => 12450.00,
                'tax_rate' => 18.00,
                'stock_quantity' => 14,
                'low_stock_threshold' => 5,
            ],
        ];

        foreach ($samples as $data) {
            Product::query()->updateOrCreate(
                ['sku' => $data['sku']],
                [...$data, 'created_by' => $owner->id, 'is_active' => true]
            );
        }

        // Add 5 extra demo products only if fewer than 10 exist (idempotent)
        $remaining = max(0, 10 - Product::query()->count());
        if ($remaining > 0) {
            Product::factory()
                ->count($remaining)
                ->for($owner, 'creator')
                ->create();
        }
    }
}
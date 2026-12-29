<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! User::query()->exists()) {
            User::factory()->create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'role' => UserRole::Admin,
                'is_active' => true,
            ]);
        }

        $this->call([
            CustomerSeeder::class,
            ProductSeeder::class,
            InvoiceSeeder::class,
            PaymentSeeder::class,
            AiConversationSeeder::class,
            ApprovalAndAuditSeeder::class,
        ]);
    }
}
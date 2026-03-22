<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@b2b-order.local',
            'company_name' => 'B2B Platform Admin',
        ]);

        // Named supplier accounts
        User::factory()->supplier()->create([
            'name' => 'John Electronics',
            'email' => 'supplier1@b2b-order.local',
            'company_name' => 'TechSupply Co.',
        ]);

        User::factory()->supplier()->create([
            'name' => 'Sarah Industrial',
            'email' => 'supplier2@b2b-order.local',
            'company_name' => 'Industrial Parts Ltd.',
        ]);

        // Named buyer accounts
        User::factory()->buyer()->create([
            'name' => 'Mike Retail',
            'email' => 'buyer1@b2b-order.local',
            'company_name' => 'RetailChain Inc.',
        ]);

        User::factory()->buyer()->create([
            'name' => 'Lisa Commerce',
            'email' => 'buyer2@b2b-order.local',
            'company_name' => 'Global Commerce LLC',
        ]);

        // Random suppliers and buyers
        User::factory()->supplier()->count(5)->create();
        User::factory()->buyer()->count(10)->create();

        // Edge cases
        User::factory()->buyer()->unverified()->count(2)->create();
        User::factory()->supplier()->suspended()->create();
    }
}

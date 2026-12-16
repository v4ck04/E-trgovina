<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Pravi admin i test kupca. Podaci za prijavu se podešavaju u .env
     * (ADMIN_EMAIL / ADMIN_PASSWORD) i služe SAMO za lokalni razvoj.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@example.com')]);
        $admin->name = 'Administrator';
        $admin->password = env('ADMIN_PASSWORD', 'password');
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $customer = User::firstOrNew(['email' => 'kupac@example.com']);
        $customer->name = 'Test Kupac';
        $customer->password = 'password';
        $customer->role = User::ROLE_CUSTOMER;
        $customer->save();
    }
}

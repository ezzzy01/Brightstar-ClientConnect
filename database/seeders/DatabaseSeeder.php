<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts, one per role. All use the password "password".
     * Run with: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Aina Admin', 'email' => 'admin@clientconnect.test', 'role' => Role::Admin],
            ['name' => 'Sam Support', 'email' => 'support@clientconnect.test', 'role' => Role::Support],
            ['name' => 'Umar Staff', 'email' => 'user@clientconnect.test', 'role' => Role::User],
        ];

        foreach ($accounts as $account) {
            User::factory()->role($account['role'])->create([
                'name' => $account['name'],
                'email' => $account['email'],
            ]);
        }

        // 60 sample customers, each "added by" one of the staff accounts.
        $staff = User::pluck('id');
        Customer::factory(60)->create(fn () => ['created_by' => $staff->random()]);
    }
}

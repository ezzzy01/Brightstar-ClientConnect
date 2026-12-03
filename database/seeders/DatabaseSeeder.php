<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Enums\TicketStatus;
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
            ['name' => 'Kavitha Support', 'email' => 'support2@clientconnect.test', 'role' => Role::Support],
        ];

        foreach ($accounts as $account) {
            User::factory()->role($account['role'])->create([
                'name' => $account['name'],
                'email' => $account['email'],
            ]);
        }

        // Someone who just registered: shows up under Users > Waiting for approval.
        User::factory()->pending()->create(['name' => 'Nadia Newhire', 'email' => 'new@clientconnect.test']);

        // 60 sample customers, each "added by" one of the staff accounts.
        $staff = User::approved()->pluck('id');
        // Added over the last 6 months, so "new this month" and date filters look realistic.
        $customers = Customer::factory(60)->create(fn () => [
            'created_by' => $staff->random(),
            'created_at' => now()->subDays(random_int(0, 180))->setTime(random_int(9, 18), random_int(0, 59)),
        ]);

        // Each customer: 0-5 past interactions, and 1 in 4 customers also has a recent
        // one asking for a follow-up (some overdue, some next week, a few already done).
        foreach ($customers as $customer) {
            Interaction::factory(random_int(0, 5))->create([
                'customer_id' => $customer->id,
                'user_id' => fn () => $staff->random(),
            ]);

            if (random_int(1, 4) === 1) {
                Interaction::factory()->withRealisticFollowUp()->create([
                    'customer_id' => $customer->id,
                    'user_id' => $staff->random(),
                    'follow_up_done_at' => random_int(1, 4) === 1 ? now()->subDay() : null,
                ]);
            }
        }

        // 40 helpdesk tickets: most still active, assigned to support staff or an admin.
        $assignable = User::assignable()->pluck('id');
        $statuses = [TicketStatus::Open, TicketStatus::Open, TicketStatus::InProgress, TicketStatus::InProgress, TicketStatus::Resolved, TicketStatus::Closed];
        Ticket::factory(40)->create(fn () => [
            'customer_id' => $customers->random()->id,
            'status' => $statuses[array_rand($statuses)],
            'assigned_to' => fn () => random_int(1, 5) === 1 ? null : $assignable->random(),
            'created_by' => $staff->random(),
            // Resolved/closed tickets took between 3 hours and 5 days (capped at now).
            'resolved_at' => fn (array $t) => TicketStatus::from($t['status'] instanceof TicketStatus ? $t['status']->value : $t['status'])->isActive()
                ? null
                : $t['created_at']->copy()->addHours(random_int(3, 120))->min(now()),
        ]);
    }
}

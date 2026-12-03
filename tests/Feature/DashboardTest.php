<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_totals_and_lists(): void
    {
        Customer::factory(3)->create();
        Ticket::factory()->create(['title' => 'Urgent GPU issue', 'priority' => 'high']);
        Ticket::factory()->status(TicketStatus::Closed)->create(['title' => 'Old closed issue']);

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('Active tickets')
            ->assertSee('Urgent GPU issue')
            ->assertDontSee('Old closed issue')
            ->assertSee('data-dashboard-charts', false);
    }

    public function test_follow_ups_list_shows_only_my_own_unless_admin(): void
    {
        $me = User::factory()->create();
        Interaction::factory()->followUp(0)->create(['user_id' => $me->id, 'notes' => 'My callback', 'occurred_at' => now()->subDays(20)]);
        Interaction::factory()->followUp(0)->create(['notes' => 'Someone elses callback', 'occurred_at' => now()->subDays(20)]);
        // Six newer ones fill the "Recent interactions" box, so only the follow-ups box can show the two above.
        Interaction::factory(6)->create(['occurred_at' => now()]);

        $this->actingAs($me)->get('/dashboard')->assertSee('My callback')->assertDontSee('Someone elses callback');
        $this->actingAs(User::factory()->role(Role::Admin)->create())->get('/dashboard')
            ->assertSee('My callback')->assertSee('Someone elses callback');
    }

    public function test_support_sees_their_own_ticket_queue(): void
    {
        $support = User::factory()->role(Role::Support)->create();
        Ticket::factory()->create(['title' => 'Mine', 'assigned_to' => $support->id]);
        Ticket::factory()->create(['title' => 'Not mine']);

        $this->actingAs($support)->get('/dashboard')->assertSee('My active tickets')->assertSee('Mine')->assertDontSee('Not mine');
    }

    public function test_chart_data_endpoint(): void
    {
        Interaction::factory()->create(['type' => 'call', 'occurred_at' => now()]);
        Interaction::factory()->create(['type' => 'call', 'occurred_at' => now()]);
        Interaction::factory()->create(['type' => 'email', 'occurred_at' => now()->subWeeks(2)]);
        Interaction::factory()->create(['type' => 'meeting', 'occurred_at' => now()->subWeeks(20)]); // outside 12 weeks
        Ticket::factory()->create(['priority' => 'high']);                               // open
        Ticket::factory()->status(TicketStatus::InProgress)->create(['priority' => 'low']);
        Ticket::factory()->status(TicketStatus::Closed)->create(['priority' => 'high']); // not active

        $json = $this->actingAs(User::factory()->create())->getJson('/dashboard/charts')->assertOk()->json();

        $weekly = collect($json['interactionsPerWeek']['series'])->keyBy('key');
        $this->assertCount(12, $json['interactionsPerWeek']['labels']);
        $this->assertSame(2, $weekly['call']['data'][11]);   // this week
        $this->assertSame(1, $weekly['email']['data'][9]);   // two weeks ago
        $this->assertSame(0, array_sum($weekly['meeting']['data']));
        $byStatus = $json['activeTicketsByStatus'];
        $priorities = collect($byStatus['series'])->keyBy('key');
        $this->assertSame(['Open', 'In progress'], $byStatus['labels']);
        $this->assertSame(['high', 'medium', 'low'], $priorities->keys()->all()); // High first
        $this->assertSame([1, 0], $priorities['high']['data']);                  // the closed one isn't counted
        $this->assertSame([0, 0], $priorities['medium']['data']);
        $this->assertSame([0, 1], $priorities['low']['data']);
    }

    public function test_tiles_split_tickets_by_status_and_follow_ups_by_date(): void
    {
        Ticket::factory(2)->create();                                 // open
        Ticket::factory()->status(TicketStatus::InProgress)->create();
        Ticket::factory()->status(TicketStatus::Resolved)->create(); // not active
        Interaction::factory()->followUp(-2)->create();              // overdue
        Interaction::factory()->followUp(0)->create();               // due today
        Interaction::factory()->followUp(5)->create();               // pending, not due yet

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertSee('2 open · 1 in progress')
            ->assertSee('Pending follow-ups')
            ->assertSee('1 overdue · 1 due today');
    }

    public function test_chart_data_needs_an_approved_login(): void
    {
        $this->getJson('/dashboard/charts')->assertUnauthorized();
        $this->actingAs(User::factory()->pending()->create())->getJson('/dashboard/charts')->assertForbidden();
    }
}

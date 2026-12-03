<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        // Most ticket actions belong to the support team (see TicketPolicy).
        $this->user = User::factory()->role(Role::Support)->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => Customer::factory()->create()->id,
            'title' => 'GPU artifacts in games',
            'description' => 'Coloured lines after 10 minutes of gaming.',
            'status' => 'open',
            'priority' => 'high',
            'assigned_to' => null,
        ], $overrides);
    }

    public function test_user_can_create_a_ticket_and_assign_it(): void
    {
        $support = User::factory()->role(Role::Support)->create();

        $this->actingAs($this->user)->post('/tickets', $this->validData(['assigned_to' => $support->id]));

        $ticket = Ticket::first();
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame($support->id, $ticket->assigned_to);
        $this->assertSame($this->user->id, $ticket->created_by);
    }

    public function test_ticket_needs_a_real_customer_and_valid_enums(): void
    {
        $this->actingAs($this->user)
            ->post('/tickets', $this->validData(['customer_id' => 999, 'status' => 'pending', 'priority' => 'urgent', 'assigned_to' => 999]))
            ->assertSessionHasErrors(['customer_id', 'status', 'priority', 'assigned_to']);

        $this->assertSame(0, Ticket::count());
    }

    public function test_create_form_preselects_customer_from_url(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->user)->get("/tickets/create?customer={$customer->id}")
            ->assertOk()
            ->assertSee('value="'.$customer->id.'" selected', false);
    }

    public function test_resolving_sets_resolved_at_and_reopening_clears_it(): void
    {
        $ticket = Ticket::factory()->create();
        $this->assertNull($ticket->resolved_at);

        $this->actingAs($this->user)->patch(route('tickets.quick-update', $ticket), ['status' => 'resolved']);
        $this->assertNotNull($ticket->fresh()->resolved_at);

        $this->actingAs($this->user)->patch(route('tickets.quick-update', $ticket), ['status' => 'in_progress']);
        $this->assertNull($ticket->fresh()->resolved_at);
    }

    public function test_quick_update_reassigns(): void
    {
        $ticket = Ticket::factory()->create();
        $support = User::factory()->role(Role::Support)->create();

        $this->actingAs($this->user)
            ->patch(route('tickets.quick-update', $ticket), ['status' => 'in_progress', 'assigned_to' => $support->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($support->id, $ticket->fresh()->assigned_to);
        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_default_list_shows_active_tickets_only(): void
    {
        Ticket::factory()->create(['title' => 'Active one']);
        Ticket::factory()->status(TicketStatus::Closed)->create(['title' => 'Closed one']);

        $this->actingAs($this->user)->get('/tickets')->assertSee('Active one')->assertDontSee('Closed one');
        $this->actingAs($this->user)->get('/tickets?status=all')->assertSee('Active one')->assertSee('Closed one');
    }

    public function test_filters_by_priority_assignee_and_customer_name(): void
    {
        $support = User::factory()->role(Role::Support)->create();
        $tan = Customer::factory()->create(['name' => 'Tan Mei Ling']);
        Ticket::factory()->create(['title' => 'High for support', 'priority' => 'high', 'assigned_to' => $support->id]);
        Ticket::factory()->create(['title' => 'Low unassigned', 'priority' => 'low']);
        Ticket::factory()->for($tan)->create(['title' => 'Tan ticket', 'priority' => 'medium']);

        $this->actingAs($this->user)->get('/tickets?priority=high')->assertSee('High for support')->assertDontSee('Low unassigned');
        $this->actingAs($this->user)->get('/tickets?assigned=unassigned')->assertSee('Low unassigned')->assertDontSee('High for support');
        $this->actingAs($this->user)->get("/tickets?assigned={$support->id}")->assertSee('High for support')->assertDontSee('Tan ticket');
        $this->actingAs($this->user)->get('/tickets?q=mei+ling')->assertSee('Tan ticket')->assertDontSee('Low unassigned');
    }

    public function test_priority_sort_puts_high_first(): void
    {
        Ticket::factory()->create(['title' => 'Low A', 'priority' => 'low']);
        Ticket::factory()->create(['title' => 'High B', 'priority' => 'high']);
        Ticket::factory()->create(['title' => 'Medium C', 'priority' => 'medium']);

        $this->actingAs($this->user)->get('/tickets')->assertSeeInOrder(['High B', 'Medium C', 'Low A']);
    }

    public function test_invalid_filter_value_is_rejected(): void
    {
        $this->actingAs($this->user)->get('/tickets?status=deleted')->assertSessionHasErrors('status');
    }

    public function test_support_can_edit_and_admin_can_delete_a_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs($this->user)->put("/tickets/{$ticket->id}", $this->validData(['customer_id' => $ticket->customer_id, 'title' => 'New title']))
            ->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('New title', $ticket->fresh()->title);

        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)->delete("/tickets/{$ticket->id}")->assertRedirect('/tickets');
        $this->assertModelMissing($ticket);
    }

    public function test_customer_page_lists_their_tickets(): void
    {
        $ticket = Ticket::factory()->create(['title' => 'Wrong RAM delivered']);

        $this->actingAs($this->user)->get(route('customers.show', $ticket->customer_id))->assertSee('Wrong RAM delivered');
    }
}

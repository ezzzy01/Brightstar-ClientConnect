<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "← Back to …" on the customer and ticket pages (app/View/Components/BackLink.php). */
class BackLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_page_goes_back_to_the_filtered_interaction_log(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from('/interactions?status=pending')
            ->get(route('customers.show', $customer))
            ->assertSee('Back to interactions')
            ->assertSee('href="'.url('/interactions?status=pending').'"', false);
    }

    public function test_ticket_page_goes_back_to_the_customer_it_was_opened_from(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from(route('customers.show', $ticket->customer))
            ->get(route('tickets.show', $ticket))
            ->assertSee('Back to customer');
    }

    public function test_falls_back_to_the_list_when_you_came_from_elsewhere(): void
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create();

        // From an edit form, from the same page (after saving) and from another site: the customer list.
        foreach ([route('customers.edit', $customer), route('customers.show', $customer), 'https://example.com/x'] as $from) {
            $this->actingAs($user)->from($from)->get(route('customers.show', $customer))
                ->assertSee('Back to customers')
                ->assertSee('href="'.route('customers.index').'"', false);
        }
    }
}

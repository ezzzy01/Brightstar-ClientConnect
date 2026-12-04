<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Interaction;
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
            ->withHeader('referer', url('/interactions?status=pending'))
            ->get(route('customers.show', $customer))
            ->assertSee('Back to interactions')
            ->assertSee('href="'.url('/interactions?status=pending').'"', false);
    }

    public function test_ticket_page_goes_back_to_the_customer_it_was_opened_from(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->create())
            ->withHeader('referer', route('customers.show', $ticket->customer))
            ->get(route('tickets.show', $ticket))
            ->assertSee('Back to customer');
    }

    public function test_each_tab_goes_back_to_its_own_page(): void
    {
        // Another tab opened the ticket list last (the session's previous URL); this tab came from interactions.
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->withSession(['_previous' => ['url' => route('tickets.index')]])
            ->withHeader('referer', route('interactions.index'))
            ->get(route('customers.show', $customer))
            ->assertSee('Back to interactions')
            ->assertDontSee('Back to tickets');
    }

    public function test_goes_to_the_breadcrumb_page_when_you_came_from_elsewhere(): void
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create();

        $froms = [
            route('customers.edit', $customer),
            route('customers.show', $customer), // this page again, after saving
            'https://example.com/x',
            null,                             // typed in, or opened from a bookmark
        ];

        foreach ($froms as $from) {
            $this->actingAs($user)->withHeaders(['referer' => $from])->get(route('customers.show', $customer))
                ->assertSee('aria-label="Back to customers"', false)
                ->assertSee('href="'.route('customers.index').'"', false);
        }
    }

    public function test_interaction_edit_page_has_the_button(): void
    {
        $interaction = Interaction::factory()->create();
        $customerPage = route('customers.show', $interaction->customer);

        // Opened from the customer page (the only Edit link): back to that customer.
        $this->actingAs($interaction->user)
            ->withHeader('referer', $customerPage)
            ->get(route('interactions.edit', $interaction))
            ->assertSee('aria-label="Back to customer"', false)
            ->assertSee('href="'.$customerPage.'"', false);

        // Opened from the interaction log: back there.
        $this->actingAs($interaction->user)
            ->withHeader('referer', route('interactions.index'))
            ->get(route('interactions.edit', $interaction))
            ->assertSee('aria-label="Back to interactions"', false);
    }

    public function test_a_filtered_customer_list_still_gets_a_link(): void
    {
        // The breadcrumb leads to the plain list; Back keeps the search.
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->withHeader('referer', route('customers.index', ['q' => 'ahmad']))
            ->get(route('customers.show', $customer))
            ->assertSee('Back to customers');
    }
}

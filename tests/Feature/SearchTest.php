<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The search box in the top bar (SearchController): customers and tickets on one page. */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_search_finds_customers_and_their_tickets(): void
    {
        $faizal = Customer::factory()->create(['name' => 'Ahmad Faizal']);
        $tan = Customer::factory()->create(['name' => 'Tan Mei Ling']);
        Ticket::factory()->for($faizal)->create(['title' => 'Laptop will not boot']);
        Ticket::factory()->for($tan)->create(['title' => 'Printer jam']);

        $this->actingAs(User::factory()->create())->get('/search?q=faizal')
            ->assertOk()
            ->assertSee('Ahmad Faizal')
            ->assertSee('Laptop will not boot') // found through the customer's name
            ->assertDontSee('Tan Mei Ling')
            ->assertDontSee('Printer jam');
    }

    public function test_a_ticket_number_finds_that_ticket(): void
    {
        $ticket = Ticket::factory()->create(['title' => 'Refund status enquiry']);

        $this->actingAs(User::factory()->create())->get('/search?q='.urlencode("#{$ticket->id}"))
            ->assertSee('Refund status enquiry');
    }

    public function test_only_admins_find_a_customer_by_id_number(): void
    {
        Customer::factory()->create(['name' => 'Siti Aminah', 'id_number' => '900101-14-5678']);

        $this->actingAs(User::factory()->create())->get('/search?q=900101-14-5678')->assertDontSee('Siti Aminah');
        $this->actingAs(User::factory()->role(Role::Admin)->create())->get('/search?q=900101-14-5678')->assertSee('Siti Aminah');
    }

    public function test_an_empty_search_explains_what_to_type(): void
    {
        $this->actingAs(User::factory()->create())->get('/search')
            ->assertOk()
            ->assertSee('a ticket number like #12');
    }

    public function test_search_needs_an_approved_account(): void
    {
        $this->get('/search?q=a')->assertRedirect('/login');
        $this->actingAs(User::factory()->pending()->create())->get('/search?q=a')->assertRedirect(route('pending'));
    }
}

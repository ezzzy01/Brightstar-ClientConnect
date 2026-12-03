<?php

namespace Tests\Feature;

use App\Enums\InteractionType;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InteractionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_log_an_interaction_on_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->user)
            ->post(route('customers.interactions.store', $customer), [
                'type' => 'call',
                'occurred_at' => '2026-12-01T10:30',
                'notes' => 'Asked about GPU stock.',
                'follow_up_on' => today()->addDays(2)->toDateString(),
            ])
            ->assertRedirect(route('customers.show', $customer));

        $interaction = $customer->interactions()->first();
        $this->assertSame(InteractionType::Call, $interaction->type);
        $this->assertSame($this->user->id, $interaction->user_id);
        $this->assertTrue($interaction->hasPendingFollowUp());
    }

    public function test_invalid_type_and_past_follow_up_are_rejected(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->user)
            ->post(route('customers.interactions.store', $customer), [
                'type' => 'fax',
                'occurred_at' => 'not a date',
                'notes' => '',
                'follow_up_on' => today()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors(['type', 'occurred_at', 'notes', 'follow_up_on']);

        $this->assertSame(0, Interaction::count());
    }

    public function test_form_cannot_move_an_interaction_to_another_customer(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();

        $this->actingAs($this->user)->post(route('customers.interactions.store', $customer), [
            'type' => 'email', 'occurred_at' => '2026-12-01T10:30', 'notes' => 'Hi', 'customer_id' => $other->id,
        ]);

        $this->assertSame($customer->id, Interaction::first()->customer_id);
    }

    public function test_customer_page_shows_the_timeline(): void
    {
        $customer = Customer::factory()->create();
        Interaction::factory()->for($customer)->create(['notes' => 'Visited the showroom.']);

        $this->actingAs($this->user)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Visited the showroom.');
    }

    public function test_editing_keeps_an_old_follow_up_date_valid(): void
    {
        $interaction = Interaction::factory()->followUp(-3)->create(['user_id' => $this->user->id]); // overdue, own note

        $this->actingAs($this->user)->put(route('interactions.update', $interaction), [
            'type' => $interaction->type->value,
            'occurred_at' => $interaction->occurred_at->format('Y-m-d\TH:i'),
            'notes' => 'Updated notes',
            'follow_up_on' => $interaction->follow_up_on->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated notes', $interaction->fresh()->notes);
    }

    public function test_follow_up_can_be_marked_done(): void
    {
        $interaction = Interaction::factory()->followUp(0)->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)->patch(route('interactions.follow-up', $interaction));

        $this->assertFalse($interaction->fresh()->hasPendingFollowUp());
    }

    public function test_due_filter_shows_only_due_follow_ups(): void
    {
        Interaction::factory()->followUp(-1)->create(['notes' => 'Overdue one']);
        Interaction::factory()->followUp(5)->create(['notes' => 'Next week one']);
        Interaction::factory()->create(['notes' => 'No follow-up']);

        $this->actingAs($this->user)->get('/interactions?follow_up=due')
            ->assertOk()
            ->assertSee('Overdue one')
            ->assertDontSee('Next week one')
            ->assertDontSee('No follow-up');
    }

    public function test_customer_name_filter_uses_the_join(): void
    {
        $tan = Customer::factory()->create(['name' => 'Tan Mei Ling']);
        $ali = Customer::factory()->create(['name' => 'Ali bin Abu']);
        Interaction::factory()->for($tan)->create(['notes' => 'Tan note']);
        Interaction::factory()->for($ali)->create(['notes' => 'Ali note']);

        $this->actingAs($this->user)->get('/interactions?customer=mei')
            ->assertSee('Tan note')
            ->assertDontSee('Ali note');
    }

    public function test_list_page_avoids_n_plus_one_queries(): void
    {
        Interaction::factory(15)->create();

        DB::enableQueryLog();
        $this->actingAs($this->user)->get('/interactions')->assertOk();
        $queries = count(DB::getQueryLog());

        // Same small number of queries whether there are 15 rows or 1,500.
        $this->assertLessThan(12, $queries, "Too many queries ($queries): check eager loading.");
    }

    public function test_deleting_a_customer_deletes_their_interactions(): void
    {
        $interaction = Interaction::factory()->create();

        $this->actingAs(User::factory()->role(Role::Admin)->create())->delete(route('customers.destroy', $interaction->customer_id));

        $this->assertModelMissing($interaction); // ON DELETE CASCADE did it
    }
}

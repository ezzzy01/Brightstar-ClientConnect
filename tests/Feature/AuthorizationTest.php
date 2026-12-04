<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\AccountApproved;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Authentication = who are you (login). Authorization = what may you do (these tests).
 * Every "not allowed" case must answer 403 Forbidden and change nothing.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function as(Role $role): User
    {
        return User::factory()->role($role)->create();
    }

    // --- Approval of new sign-ups ---------------------------------------------------

    public function test_new_sign_up_must_verify_email_then_wait_for_approval(): void
    {
        Notification::fake();
        $this->post('/register', [
            'name' => 'New Person', 'email' => 'new@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);
        $user = User::firstWhere('email', 'new@example.com');

        // Step 1: email not verified yet -> "check your inbox" page
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/customers')->assertRedirect('/verify-email');

        // Step 2: verified, but not approved -> waiting page
        $user->markEmailAsVerified();
        $this->actingAs($user->fresh());
        $this->get('/customers')->assertRedirect('/pending');
        $this->get('/pending')->assertOk()->assertSee('Waiting for approval');
    }

    public function test_admin_cannot_approve_an_unverified_email(): void
    {
        $stranger = User::factory()->pending()->unverified()->create(['email' => 'boss@brightstar.example']);

        $this->actingAs($this->as(Role::Admin))
            ->patch(route('admin.users.update', $stranger), ['role' => 'admin', 'access' => 'approve'])
            ->assertSessionHasErrors('approve');

        $this->assertFalse($stranger->fresh()->isApproved());
    }

    public function test_pending_user_cannot_read_customer_data_by_url(): void
    {
        $customer = Customer::factory()->create(['name' => 'Secret Customer']);

        $this->actingAs(User::factory()->pending()->create())
            ->get("/customers/{$customer->id}")
            ->assertRedirect('/pending');
    }

    public function test_admin_approves_a_user_and_they_get_an_email(): void
    {
        Notification::fake();
        $pending = User::factory()->pending()->create();

        $this->actingAs($this->as(Role::Admin))
            ->patch(route('admin.users.update', $pending), ['role' => 'support', 'access' => 'approve'])
            ->assertSessionHasNoErrors();

        $pending->refresh();
        $this->assertTrue($pending->isApproved());
        $this->assertSame(Role::Support, $pending->role);
        Notification::assertSentTo($pending, AccountApproved::class);
        $this->actingAs($pending)->get('/customers')->assertOk();
    }

    public function test_revoked_user_loses_access(): void
    {
        $user = $this->as(Role::User);

        $this->actingAs($this->as(Role::Admin))
            ->patch(route('admin.users.update', $user), ['role' => 'user', 'access' => 'revoke']);

        $this->actingAs($user->fresh())->get('/customers')->assertRedirect('/pending');
    }

    // --- Admin area -------------------------------------------------------------------

    public function test_only_admins_see_user_management(): void
    {
        $this->actingAs($this->as(Role::User))->get('/admin/users')->assertForbidden();
        $this->actingAs($this->as(Role::Support))->get('/admin/users')->assertForbidden();
        $this->actingAs($this->as(Role::Admin))->get('/admin/users')->assertOk();
    }

    public function test_staff_cannot_promote_themselves_to_admin(): void
    {
        $user = $this->as(Role::User);

        $this->actingAs($user)
            ->patch(route('admin.users.update', $user), ['role' => 'admin', 'access' => 'keep'])
            ->assertForbidden();

        $this->assertSame(Role::User, $user->fresh()->role);
    }

    public function test_admin_cannot_demote_or_delete_themselves(): void
    {
        $admin = $this->as(Role::Admin);

        $this->actingAs($admin)->patch(route('admin.users.update', $admin), ['role' => 'user', 'access' => 'keep'])->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    // --- Customers --------------------------------------------------------------------

    public function test_only_admin_can_delete_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->as(Role::User))->delete("/customers/{$customer->id}")->assertForbidden();
        $this->actingAs($this->as(Role::Support))->delete("/customers/{$customer->id}")->assertForbidden();
        $this->assertModelExists($customer);
    }

    public function test_edit_customer_page_hides_delete_button_from_staff(): void
    {
        // Delete sits at the bottom of the edit page, not on the customer page next to Edit.
        $customer = Customer::factory()->create();

        $this->actingAs($this->as(Role::User))->get("/customers/{$customer->id}/edit")->assertDontSee('name="_method" value="DELETE"', false);
        $this->actingAs($this->as(Role::Admin))->get("/customers/{$customer->id}/edit")->assertSee('name="_method" value="DELETE"', false);
        $this->actingAs($this->as(Role::Admin))->get("/customers/{$customer->id}")->assertDontSee('name="_method" value="DELETE"', false);
    }

    // --- Interactions: the IDOR example ------------------------------------------------

    public function test_cannot_edit_someone_elses_interaction_by_changing_the_id(): void
    {
        $author = $this->as(Role::User);
        $other = $this->as(Role::User);
        $note = Interaction::factory()->create(['user_id' => $author->id, 'notes' => 'Original']);

        $this->actingAs($other)->get("/interactions/{$note->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/interactions/{$note->id}", [
            'type' => 'call', 'occurred_at' => '2026-12-01T10:00', 'notes' => 'Hacked',
        ])->assertForbidden();
        $this->actingAs($other)->delete("/interactions/{$note->id}")->assertForbidden();

        $this->assertSame('Original', $note->fresh()->notes);
    }

    public function test_cannot_mark_someone_elses_follow_up_done(): void
    {
        $note = Interaction::factory()->followUp(0)->create(['user_id' => $this->as(Role::User)->id]);

        $this->actingAs($this->as(Role::User))->patch(route('interactions.follow-up', $note))->assertForbidden();
        $this->assertTrue($note->fresh()->hasPendingFollowUp());

        $this->actingAs($this->as(Role::Admin))->patch(route('interactions.follow-up', $note));
        $this->assertFalse($note->fresh()->hasPendingFollowUp());
    }

    public function test_author_and_admin_can_edit_an_interaction(): void
    {
        $author = $this->as(Role::User);
        $note = Interaction::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->get("/interactions/{$note->id}/edit")->assertOk();
        $this->actingAs($this->as(Role::Admin))->get("/interactions/{$note->id}/edit")->assertOk();
    }

    // --- Tickets ----------------------------------------------------------------------

    public function test_staff_can_open_a_ticket_but_not_change_its_status(): void
    {
        $staff = $this->as(Role::User);
        $customer = Customer::factory()->create();

        $this->actingAs($staff)->post('/tickets', [
            'customer_id' => $customer->id, 'title' => 'Broken fan', 'description' => 'Noisy',
            'status' => 'open', 'priority' => 'low',
        ])->assertRedirect();

        $ticket = Ticket::first();
        $this->actingAs($staff)->patch(route('tickets.quick-update', $ticket), ['status' => 'closed'])->assertForbidden();
        $this->actingAs($staff)->get("/tickets/{$ticket->id}/edit")->assertForbidden();
        $this->assertTrue($ticket->fresh()->status->isActive());
    }

    public function test_staff_cannot_create_a_closed_or_assigned_ticket(): void
    {
        $support = $this->as(Role::Support);

        $this->actingAs($this->as(Role::User))->post('/tickets', [
            'customer_id' => Customer::factory()->create()->id, 'title' => 'Sneaky', 'description' => 'x',
            'status' => 'closed', 'priority' => 'high', 'assigned_to' => $support->id,
        ]);

        $ticket = Ticket::first();
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertNull($ticket->assigned_to);
        $this->assertSame(TicketPriority::High, $ticket->priority); // reporters may set urgency
    }

    public function test_tickets_can_only_be_assigned_to_support_or_admin(): void
    {
        $ticket = Ticket::factory()->create();
        $staff = $this->as(Role::User);

        $this->actingAs($this->as(Role::Support))
            ->patch(route('tickets.quick-update', $ticket), ['status' => 'open', 'assigned_to' => $staff->id])
            ->assertSessionHasErrors('assigned_to');
    }

    public function test_support_cannot_delete_tickets(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs($this->as(Role::Support))->delete("/tickets/{$ticket->id}")->assertForbidden();
        $this->assertModelExists($ticket);
    }
}

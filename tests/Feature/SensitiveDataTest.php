<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * IC numbers (MyKad) are the most sensitive field in the CRM: they contain a date of birth.
 * Admins see and change them; everyone else sees only the last 4 characters
 * (gate view-sensitive-data, component x-id-number, CustomerRequest).
 */
class SensitiveDataTest extends TestCase
{
    use RefreshDatabase;

    private const IC = '900101-14-5678';

    private const NOTE = 'Only an admin can see or change the full ID number.';

    private function customer(): Customer
    {
        return Customer::factory()->create(['name' => 'Siti Aminah', 'phone' => '012-345 6789', 'id_number' => self::IC]);
    }

    public function test_staff_and_support_see_only_the_last_four_characters(): void
    {
        $customer = $this->customer();

        foreach ([Role::User, Role::Support] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)->get('/customers')->assertDontSee(self::IC)->assertSee('••••••-••-5678');
            $this->actingAs($user)->get("/customers/{$customer->id}")->assertDontSee(self::IC)->assertSee('Hidden, ends in 5678');
            $this->actingAs($user)->get("/customers/{$customer->id}/edit")->assertDontSee(self::IC)->assertSee(self::NOTE);
        }
    }

    public function test_admin_sees_the_full_number(): void
    {
        $customer = $this->customer();
        $admin = User::factory()->role(Role::Admin)->create();

        $this->actingAs($admin)->get('/customers')->assertSee(self::IC);
        $this->actingAs($admin)->get("/customers/{$customer->id}")->assertSee(self::IC);
        $this->actingAs($admin)->get("/customers/{$customer->id}/edit")->assertSee(self::IC)->assertDontSee(self::NOTE);
    }

    public function test_staff_cannot_change_a_saved_number_even_with_a_hand_made_request(): void
    {
        $customer = $this->customer();

        $this->actingAs(User::factory()->create())->put("/customers/{$customer->id}", [
            'name' => 'Siti Aminah binti Ali', 'phone' => '012-345 6789', 'id_number' => '111111-11-1111',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame('Siti Aminah binti Ali', $customer->name); // the rest of the form still saves
        $this->assertSame(self::IC, $customer->id_number);          // the IC number does not change
    }

    public function test_staff_can_fill_in_a_number_when_there_is_none_yet(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/customers', ['name' => 'New Customer', 'phone' => '012-345 6789', 'id_number' => self::IC])
            ->assertRedirect();
        $this->assertDatabaseHas('customers', ['name' => 'New Customer', 'id_number' => self::IC]);

        $noNumber = Customer::factory()->create(['phone' => '013-222 3333', 'id_number' => null]);
        $this->actingAs($user)->put("/customers/{$noNumber->id}", ['name' => $noNumber->name, 'phone' => '013-222 3333', 'id_number' => '850505-10-1234'])
            ->assertRedirect();
        $this->assertSame('850505-10-1234', $noNumber->fresh()->id_number);
    }

    public function test_admin_can_change_a_saved_number(): void
    {
        $customer = $this->customer();

        $this->actingAs(User::factory()->role(Role::Admin)->create())->put("/customers/{$customer->id}", [
            'name' => $customer->name, 'phone' => '012-345 6789', 'id_number' => '850505-10-1234',
        ])->assertRedirect();

        $this->assertSame('850505-10-1234', $customer->fresh()->id_number);
    }

    public function test_only_admins_search_by_id_number_and_only_in_full(): void
    {
        $this->customer();
        $user = User::factory()->create();

        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)->get('/customers?q='.urlencode(self::IC))->assertSee('Siti Aminah');
        $this->actingAs($admin)->get('/customers?q=900101145678')->assertSee('Siti Aminah'); // typed without dashes
        $this->actingAs($admin)->get('/customers?q=900101')->assertDontSee('Siti Aminah');   // a birth date alone finds nobody

        // Anyone who sees only the last 4 can't search by IC at all: a match would confirm a guess.
        $this->actingAs($user)->get('/customers?q='.urlencode(self::IC))
            ->assertDontSee('Siti Aminah')
            ->assertSee('Search name, email or phone');
    }

    public function test_guessing_numbers_through_the_form_stops_after_five_taken_answers(): void
    {
        $this->customer();
        Log::spy();
        $staff = User::factory()->create();
        $form = fn (string $idNumber) => ['name' => 'Walk-in Customer', 'phone' => '012-345 6789', 'id_number' => $idNumber];

        // Up to 5 "already taken" answers an hour: plenty for honest typos.
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($staff)->post('/customers', $form(self::IC))
                ->assertSessionHasErrors(['id_number' => 'Another customer already has this ID number.']);
        }

        // Then every ID number is refused, taken or not, so the answer gives nothing away.
        $this->actingAs($staff)->post('/customers', $form('850505-10-1234'))->assertSessionHasErrors([
            'id_number' => 'Too many ID numbers you entered already belong to other customers. Save without one, ask an admin, or try again in 60 minutes.',
        ]);
        $this->assertDatabaseMissing('customers', ['id_number' => '850505-10-1234']);

        // The customer can still be saved without one, and admins are never limited.
        $this->actingAs($staff)->post('/customers', $form(''))->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->role(Role::Admin)->create())->post('/customers', $form('850505-10-1234'))->assertSessionHasNoErrors();

        // Who and how often is logged, never the number.
        Log::shouldHaveReceived('warning')->times(5)->withArgs(
            fn (string $message, array $context = []) => ! str_contains($message.json_encode($context), '5678')
        );

        // An hour later the limit is gone.
        $this->travel(61)->minutes();
        $this->actingAs($staff)->post('/customers', $form('770707-07-7777'))->assertSessionHasNoErrors();
    }

    public function test_the_number_never_appears_in_json(): void
    {
        $customer = $this->customer();

        $this->assertArrayNotHasKey('id_number', $customer->toArray());
        $this->assertStringNotContainsString(self::IC, $customer->toJson());
    }

    public function test_masking_keeps_dashes_and_never_shows_more_than_half(): void
    {
        $this->assertSame('••••••-••-5678', Customer::make(['id_number' => '900101-14-5678'])->maskedIdNumber());
        $this->assertSame('•••••4567', Customer::make(['id_number' => 'A12344567'])->maskedIdNumber()); // passport
        $this->assertSame('•••456', Customer::make(['id_number' => '123456'])->maskedIdNumber());       // short: half hidden
        $this->assertNull(Customer::make(['id_number' => null])->maskedIdNumber());
    }
}

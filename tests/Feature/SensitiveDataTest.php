<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Requests\CustomerRequest;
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

    public function test_guessing_numbers_through_the_form_is_cut_off_after_30_checks_an_hour(): void
    {
        $this->customer();
        Log::spy();
        $staff = User::factory()->create();
        $refused = "You've checked too many ID numbers this hour. Save the customer without one, ask an admin, or try again in 60 minutes.";

        // The trick a guesser would use: leave the name empty so nothing is saved, then read the ID-number error.
        $probe = fn (string $idNumber) => $this->actingAs($staff)->post('/customers', ['name' => '', 'phone' => '012-345 6789', 'id_number' => $idNumber]);

        for ($i = 1; $i < CustomerRequest::ID_NUMBER_CHECKS_PER_HOUR; $i++) {
            $probe(sprintf('900101-14-%04d', $i))->assertSessionHasErrors('name')->assertSessionDoesntHaveErrors('id_number');
        }
        $probe(self::IC)->assertSessionHasErrors(['id_number' => 'Another customer already has this ID number.']); // check 30

        // From check 31 on, every ID number is refused, taken or not, so the answer gives nothing away.
        $probe(self::IC)->assertSessionHasErrors(['id_number' => $refused]);
        $probe('850505-10-1234')->assertSessionHasErrors(['id_number' => $refused]);

        // A customer can still be saved without an ID number, and admins are never limited.
        $this->actingAs($staff)->post('/customers', ['name' => 'Walk-in Customer', 'phone' => '012-345 6789'])->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->role(Role::Admin)->create())
            ->post('/customers', ['name' => 'Walk-in Customer', 'phone' => '012-345 6789', 'id_number' => '850505-10-1234'])
            ->assertSessionHasNoErrors();

        // The log says who, never the number.
        $only = fn (string $words) => fn (string $message, array $context = []) => str_contains($message, $words) && $context === ['user_id' => $staff->id];
        Log::shouldHaveReceived('warning')->withArgs($only('already belongs'))->once();
        Log::shouldHaveReceived('warning')->withArgs($only('refused'))->twice();

        // An hour later the limit is gone.
        $this->travel(61)->minutes();
        $probe('770707-07-7777')->assertSessionDoesntHaveErrors('id_number');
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

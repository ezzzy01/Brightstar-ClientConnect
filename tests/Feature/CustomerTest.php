<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'id_number' => '900101-14-5678',
            'phone' => '012-345 6789',
            'address' => '12, Jalan Cheras, 56000 Kuala Lumpur',
            'notes' => 'Prefers WhatsApp.',
        ], $overrides);
    }

    public function test_guests_cannot_see_customers(): void
    {
        $this->get('/customers')->assertRedirect('/login');
    }

    public function test_list_shows_customers(): void
    {
        Customer::factory()->create(['name' => 'Ahmad Faizal']);

        $this->actingAs(User::factory()->create())
            ->get('/customers')
            ->assertOk()
            ->assertSee('Ahmad Faizal');
    }

    public function test_search_matches_name_phone_and_full_id_number(): void
    {
        Customer::factory()->create(['name' => 'Ahmad Faizal', 'phone' => '011-1111 1111', 'id_number' => '111111-11-1111']);
        Customer::factory()->create(['name' => 'Tan Mei Ling', 'phone' => '019-9999 9999', 'id_number' => '999999-99-9999']);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/customers?q=faizal')->assertSee('Ahmad Faizal')->assertDontSee('Tan Mei Ling');
        $this->actingAs($user)->get('/customers?q=019-9999')->assertSee('Tan Mei Ling')->assertDontSee('Ahmad Faizal');
        // ID numbers: only admins search by them, and only in full (SensitiveDataTest covers the rest).
        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)->get('/customers?q=111111-11-1111')->assertSee('Ahmad Faizal')->assertDontSee('Tan Mei Ling');
        $this->actingAs($admin)->get('/customers?q=111111-11')->assertDontSee('Ahmad Faizal'); // part of an IC finds nobody
    }

    public function test_user_can_add_a_customer(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/customers', $this->validData());

        $customer = Customer::firstWhere('email', 'siti@example.com');
        $response->assertRedirect(route('customers.show', $customer));
        $this->assertSame('Siti Aminah', $customer->name);
        $this->assertSame($user->id, $customer->created_by); // set by the controller, not the form
    }

    public function test_validation_rejects_bad_input(): void
    {
        Customer::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->create())
            ->post('/customers', $this->validData([
                'name' => '',
                'email' => 'taken@example.com',
                'phone' => 'call me',
                'id_number' => '90 01 01; DROP',
            ]))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'id_number']);

        $this->assertSame(1, Customer::count());
    }

    public function test_form_cannot_set_created_by(): void
    {
        $other = User::factory()->create();

        $this->actingAs($user = User::factory()->create())
            ->post('/customers', $this->validData(['created_by' => $other->id]));

        $this->assertSame($user->id, Customer::first()->created_by);
    }

    public function test_user_can_update_a_customer_keeping_the_same_email(): void
    {
        $customer = Customer::factory()->create(['email' => 'siti@example.com']);

        // Same email as before must not fail the "unique" rule.
        $this->actingAs(User::factory()->create())
            ->put("/customers/{$customer->id}", $this->validData(['name' => 'Siti Aminah binti Ali']))
            ->assertRedirect(route('customers.show', $customer))
            ->assertSessionHasNoErrors();

        $this->assertSame('Siti Aminah binti Ali', $customer->fresh()->name);
    }

    public function test_admin_can_delete_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->role(Role::Admin)->create())
            ->delete("/customers/{$customer->id}")
            ->assertRedirect('/customers');

        $this->assertModelMissing($customer);
    }

    public function test_unknown_customer_gives_404(): void
    {
        $this->actingAs(User::factory()->create())->get('/customers/99999')->assertNotFound();
    }
}

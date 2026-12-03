<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_registrations_get_the_lowest_role(): void
    {
        $this->post('/register', [
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame(Role::User, User::where('email', 'new@example.com')->first()->role);
    }

    public function test_sign_up_form_cannot_make_itself_admin(): void
    {
        // An attacker adds an extra field to the form. Because 'role' is not
        // fillable, Laravel ignores it.
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $this->assertFalse(User::where('email', 'sneaky@example.com')->first()->isAdmin());
    }

    public function test_seeder_creates_one_account_per_role(): void
    {
        $this->seed();

        $this->assertTrue(User::where('email', 'admin@clientconnect.test')->first()->isAdmin());
        $this->assertTrue(User::where('email', 'support@clientconnect.test')->first()->hasRole(Role::Support));
        $this->assertSame(Role::User, User::where('email', 'user@clientconnect.test')->first()->role);
    }

    public function test_home_page_sends_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
    }
}

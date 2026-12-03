<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** Error pages (resources/views/errors): the app's own look, and they work without a session or a database. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_page_works_for_visitors_who_are_not_signed_in(): void
    {
        // An unknown address is a 404 before any middleware runs: no session, no signed-in user.
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee("We can't find that page")
            ->assertSee('Go to the dashboard')
            ->assertDontSee('id="sidebar"', false);
    }

    public function test_a_deleted_record_gives_signed_in_people_the_same_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/customers/999999')
            ->assertNotFound()
            ->assertSee("We can't find that page");
    }

    public function test_a_forbidden_page_says_which_role_you_have_and_who_can_help(): void
    {
        $this->actingAs(User::factory()->role(Role::User)->create())->get('/admin/users')
            ->assertForbidden()
            ->assertSee("You don't have access to this")
            ->assertSee('<strong class="font-semibold text-ink">Staff</strong>', false)
            ->assertSee('ask an admin');
    }

    public function test_a_crash_shows_an_apology_and_never_the_details(): void
    {
        Exceptions::fake();
        config(['app.debug' => false]);
        Route::get('/_test/crash', fn () => throw new RuntimeException('DB password is hunter2'));

        $this->get('/_test/crash')
            ->assertInternalServerError()
            ->assertSee('Something went wrong on our side')
            ->assertDontSee('hunter2');

        Exceptions::assertReported(RuntimeException::class); // the details go to the log instead
    }

    public function test_an_expired_form_explains_what_to_do(): void
    {
        // CSRF checks are off in tests, so the 419 is raised directly.
        Route::get('/_test/expired', fn () => abort(419));

        $this->get('/_test/expired')->assertStatus(419)->assertSee('This page expired')->assertSee('Nothing was saved.');
    }

    public function test_other_codes_get_the_same_branded_page(): void
    {
        Route::get('/_test/busy', fn () => abort(503));
        Route::get('/_test/slow-down', fn () => abort(429));

        $this->get('/logout')->assertStatus(405)->assertSee("That request didn't work")->assertSee('Error 405'); // POST only
        $this->get('/_test/busy')->assertServiceUnavailable()->assertSee('Back in a few minutes');
        $this->get('/_test/slow-down')->assertTooManyRequests()->assertSee('Too many requests');
    }

    public function test_go_back_only_offers_pages_on_this_site(): void
    {
        $this->get('/no-such-page', ['Referer' => url('/customers?q=tan')])->assertSee('Go back');
        $this->get('/no-such-page', ['Referer' => 'https://example.com/customers'])->assertDontSee('Go back');
    }
}

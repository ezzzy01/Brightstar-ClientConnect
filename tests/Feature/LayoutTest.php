<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The page shell: sidebar links per role, the current page, and the counts (App\View\Components\Sidebar). */
class LayoutTest extends TestCase
{
    use RefreshDatabase;

    /** Reads the page like a browser (PHP 8.4's HTML5 parser) and returns the sidebar links: label => count. */
    private function sidebar(string $html, string $selector = '#sidebar a.side-link'): array
    {
        $links = [];
        foreach (HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll($selector) as $link) {
            $label = trim($link->querySelector('span')->textContent);
            $count = $link->querySelector('.side-count');
            $links[$label] = $count ? (int) $count->textContent : null;
        }

        return $links;
    }

    public function test_each_role_sees_only_its_own_links(): void
    {
        $everyone = ['Dashboard', 'Customers', 'Interactions', 'Tickets'];

        $page = fn (Role $role) => $this->actingAs(User::factory()->role($role)->create())->get('/dashboard')->getContent();

        $this->assertSame($everyone, array_keys($this->sidebar($page(Role::User))));
        $this->assertSame([...$everyone, 'Reports'], array_keys($this->sidebar($page(Role::Support))));
        $this->assertSame([...$everyone, 'Reports', 'Users'], array_keys($this->sidebar($page(Role::Admin))));
    }

    public function test_the_current_page_is_marked(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/customers')->getContent();

        $this->assertSame(['Customers'], array_keys($this->sidebar($html, '#sidebar a[aria-current="page"]')));
    }

    public function test_counts_show_what_needs_attention(): void
    {
        $support = User::factory()->role(Role::Support)->create();
        Ticket::factory()->count(2)->status(TicketStatus::Open)->create(['assigned_to' => $support->id]);
        Ticket::factory()->status(TicketStatus::Resolved)->create(['assigned_to' => $support->id]); // not active
        Interaction::factory()->followUp(0)->create(['user_id' => $support->id]);                  // due today
        Interaction::factory()->followUp(5)->create(['user_id' => $support->id]);                  // not due yet

        $links = $this->sidebar($this->actingAs($support)->get('/dashboard')->getContent());
        $this->assertSame(2, $links['Tickets']);
        $this->assertSame(1, $links['Interactions']);
        $this->assertNull($links['Customers']);

        User::factory()->pending()->create();
        $admin = $this->actingAs(User::factory()->role(Role::Admin)->create())->get('/dashboard');
        $this->assertSame(1, $this->sidebar($admin->getContent())['Users']);
        $admin->assertSee('1<span class="sr-only"> waiting for approval</span>', false);
    }

    public function test_people_waiting_for_approval_see_no_crm_links(): void
    {
        $html = $this->actingAs(User::factory()->pending()->create())->get('/profile')->assertOk()->getContent();

        $this->assertSame([], $this->sidebar($html));
        $this->assertStringContainsString('waiting for an admin to approve it', $html);
        $this->assertStringNotContainsString('global-search', $html);
    }

    public function test_the_theme_is_chosen_before_the_stylesheet_loads(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/dashboard')->getContent();

        // The little script in <head> must come before the CSS, or dark mode would flash white first.
        $this->assertLessThan(strpos($html, 'rel="stylesheet"') ?: strpos($html, '@vite/client'), strpos($html, "localStorage.getItem('theme')"));
    }
}

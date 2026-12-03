<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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

    public function test_every_page_has_its_own_title_and_a_tidy_heading_outline(): void
    {
        $customer = Customer::factory()->create(['name' => "Siti O'Neil"]);
        $interaction = Interaction::factory()->for($customer)->create();
        $ticket = Ticket::factory()->for($customer)->create();
        $this->actingAs(User::factory()->role(Role::Admin)->create());

        $pages = [
            route('dashboard'), route('search', ['q' => 'siti']), route('customers.index'), route('customers.create'),
            route('customers.show', $customer), route('customers.edit', $customer), route('interactions.index'),
            route('interactions.edit', $interaction), route('tickets.index'), route('tickets.create'),
            route('tickets.show', $ticket), route('tickets.edit', $ticket), route('reports.show', 'customers'),
            route('reports.show', 'tickets'), route('admin.users.index'), route('profile.edit'),
        ];

        foreach ($pages as $url) {
            $page = HTMLDocument::createFromString($this->get($url)->assertOk()->getContent(), LIBXML_NOERROR);

            // The browser tab names the page, not only the app: "Customers · ClientConnect".
            $this->assertStringEndsWith(' · '.config('app.name'), $page->title, $url);

            // One h1, first, and then one level down at a time (h1, h2, h3), so a screen reader can skim the outline.
            $levels = array_map(fn ($h) => (int) $h->tagName[1], iterator_to_array($page->querySelectorAll('h1, h2, h3, h4, h5, h6')));
            $this->assertSame([1], array_values(array_filter($levels, fn ($level) => $level === 1)), "{$url}: one h1");
            $this->assertSame(1, $levels[0], "{$url}: the h1 comes first");
            foreach (array_slice($levels, 1) as $i => $level) {
                $this->assertLessThanOrEqual($levels[$i] + 1, $level, "{$url}: a skipped heading level");
            }
        }

        // Escaped once, not twice: a tab showing "Siti O&#039;Neil" would be the bug.
        $tab = HTMLDocument::createFromString($this->get(route('customers.show', $customer))->getContent(), LIBXML_NOERROR)->title;
        $this->assertSame("Siti O'Neil · ".config('app.name'), $tab);
    }

    public function test_deleting_a_customer_asks_first_and_says_what_goes_with_them(): void
    {
        $customer = Customer::factory()->create(['name' => "Siti O'Neil"]);
        Interaction::factory()->count(2)->for($customer)->create();
        Ticket::factory()->for($customer)->create();

        $html = $this->actingAs(User::factory()->role(Role::Admin)->create())->get(route('customers.show', $customer))->getContent();
        $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

        // Plain attribute text that Blade escapes like any other: the apostrophe arrives intact, no addslashes().
        $this->assertSame(
            "Delete Siti O'Neil? Their 2 interactions and 1 ticket will be deleted too. This can't be undone.",
            $page->querySelector('form[data-confirm]')->getAttribute('data-confirm'),
        );
        $this->assertNotNull($page->getElementById('confirm-dialog'));
    }

    public function test_views_have_no_inline_javascript_handlers(): void
    {
        // onclick="..." or onsubmit="..." would have to be allowed by a future Content-Security-Policy.
        // Confirmations use data-confirm="..." and resources/js/confirm.js instead.
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=\s*["\']/i', $file->getContents(), $file->getRelativePathname());
        }
    }
}

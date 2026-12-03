<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Exports\ReportExport;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function as(Role $role): User
    {
        return User::factory()->role($role)->create();
    }

    /** Download a CSV and return its rows as arrays. */
    private function csvRows(User $user, string $url): array
    {
        $response = $this->actingAs($user)->get($url);
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content, 'CSV should start with a UTF-8 BOM for Excel');

        $lines = array_filter(explode("\n", trim(substr($content, 3))));

        return array_map(fn ($line) => str_getcsv($line, ',', '"', ''), array_values($lines));
    }

    public function test_permissions_per_report(): void
    {
        $this->actingAs($this->as(Role::User))->get('/reports')->assertForbidden();
        $this->actingAs($this->as(Role::User))->get('/reports/tickets/csv')->assertForbidden();

        $support = $this->as(Role::Support);
        $this->actingAs($support)->get('/reports')->assertRedirect('/reports/tickets');
        $this->actingAs($support)->get('/reports/tickets')->assertOk();
        $this->actingAs($support)->get('/reports/customers/csv')->assertForbidden(); // IC numbers: admin only

        $this->actingAs($this->as(Role::Admin))->get('/reports/customers')->assertOk();
    }

    public function test_unknown_report_type_is_404(): void
    {
        $this->actingAs($this->as(Role::Admin))->get('/reports/users/csv')->assertNotFound();
    }

    public function test_ticket_csv_has_headings_and_respects_filters(): void
    {
        $tan = Customer::factory()->create(['name' => 'Tan Mei Ling']);
        Ticket::factory()->for($tan)->create(['title' => 'High open', 'priority' => 'high']);
        Ticket::factory()->create(['title' => 'Low open', 'priority' => 'low']);
        Ticket::factory()->status(TicketStatus::Closed)->create(['title' => 'High closed', 'priority' => 'high']);

        $rows = $this->csvRows($this->as(Role::Support), '/reports/tickets/csv?status=active&priority=high');

        $this->assertSame('#', $rows[0][0]);
        $this->assertCount(2, $rows); // heading + 1 ticket
        $this->assertSame('High open', $rows[1][4]);
        $this->assertSame('Tan Mei Ling', $rows[1][2]);
    }

    public function test_date_range_filter(): void
    {
        Ticket::factory()->create(['title' => 'November', 'created_at' => '2026-11-15 10:00']);
        Ticket::factory()->create(['title' => 'December', 'created_at' => '2026-12-02 10:00']);

        $rows = $this->csvRows($this->as(Role::Admin), '/reports/tickets/csv?from=2026-12-01&to=2026-12-31');

        $this->assertCount(2, $rows);
        $this->assertSame('December', $rows[1][4]);
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $this->actingAs($this->as(Role::Admin))
            ->get('/reports/tickets?from=2026-12-10&to=2026-12-01')
            ->assertSessionHasErrors('to');
    }

    public function test_customer_csv_counts_interactions_and_never_contacted_filter(): void
    {
        $busy = Customer::factory()->create(['name' => 'Busy Customer']);
        Interaction::factory(3)->for($busy)->create();
        Customer::factory()->create(['name' => 'Quiet Customer']);

        $admin = $this->as(Role::Admin);
        $all = $this->csvRows($admin, '/reports/customers/csv');
        $this->assertSame(['Busy Customer', '3'], [$all[1][0], (string) $all[1][6]]);

        $never = $this->csvRows($admin, '/reports/customers/csv?activity=never_contacted');
        $this->assertCount(2, $never);
        $this->assertSame('Quiet Customer', $never[1][0]);
        $this->assertSame('Never', $never[1][7]);
    }

    public function test_csv_cells_cannot_run_as_excel_formulas(): void
    {
        Customer::factory()->create(['name' => '=HYPERLINK("http://evil.example","Click")', 'phone' => '+6012-345 6789']);

        $rows = $this->csvRows($this->as(Role::Admin), '/reports/customers/csv');

        $this->assertSame('\'=HYPERLINK("http://evil.example","Click")', $rows[1][0]);
        $this->assertSame("'+6012-345 6789", $rows[1][1]); // also stops Excel turning a phone number into a sum
        $this->assertSame('plain', ReportExport::safeCell('plain'));
    }

    public function test_pdf_downloads(): void
    {
        Ticket::factory(3)->create();

        $response = $this->actingAs($this->as(Role::Admin))->get('/reports/tickets/pdf?status=active');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('clientconnect-tickets-', $response->headers->get('Content-Disposition'));
    }

    public function test_report_page_shows_summary_and_preview(): void
    {
        Ticket::factory()->create(['title' => 'Preview me']);

        $this->actingAs($this->as(Role::Support))->get('/reports/tickets')
            ->assertOk()
            ->assertSee('Avg. days to resolve')
            ->assertSee('Preview me');
    }
}

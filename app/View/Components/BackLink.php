<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The "← Back to …" button above a page title. It goes back to where you came from, so a customer opened from the
 * filtered interaction log returns to that same list; otherwise to the page the breadcrumb leads to.
 * It is always there, in the same place, so you never have to look for it.
 *
 * - Where you came from is the Referer header of this request. It belongs to this tab, so two tabs
 *   don't mix (the session's "previous URL" is shared by every tab). Referrer-Policy
 *   strict-origin-when-cross-origin (SecurityHeaders) sends the full address within this site.
 * - Only the pages in PLACES count, and only on this site. Anything else (an edit form, this same
 *   page after saving, another website, no Referer at all) means the parent page instead.
 */
class BackLink extends Component
{
    /** Pages worth going back to: route name => what to call it. */
    private const PLACES = [
        'dashboard' => 'dashboard',
        'customers.index' => 'customers',
        'customers.show' => 'customer',
        'interactions.index' => 'interactions',
        'tickets.index' => 'tickets',
        'tickets.show' => 'ticket',
        'search' => 'search results',
        'reports.index' => 'reports',
        'reports.show' => 'report',
    ];

    public string $url;

    public string $label;

    /** @param  string  $parent  where the page's breadcrumb leads, e.g. route('customers.index') */
    public function __construct(Request $request, string $parent)
    {
        $from = (string) $request->headers->get('referer');

        // Same site only, and not this page again.
        $usable = str_starts_with($from, $request->root().'/') && strtok($from, '?') !== $request->url();
        $label = $usable ? $this->place($from) : null;

        [$this->url, $this->label] = $label ? [$from, $label] : [$parent, $this->place($parent) ?? 'list'];
    }

    /** What to call a page of this app ("interactions"), or null if it isn't one worth going back to. */
    private function place(string $url): ?string
    {
        try {
            return self::PLACES[Route::getRoutes()->match(Request::create($url))->getName()] ?? null;
        } catch (HttpException) {
            return null; // Not a page of this app.
        }
    }

    public function render(): View
    {
        return view('components.back-link');
    }
}

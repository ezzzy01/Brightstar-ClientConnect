<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * "← Back to interactions" above a detail page's breadcrumb, when you came from somewhere the breadcrumb
 * doesn't lead: open a customer from the filtered interaction log and Back returns to that same list.
 *
 * - Where you came from is the Referer header of this request. It belongs to this tab, so two tabs
 *   don't mix (the session's "previous URL" is shared by every tab). Referrer-Policy
 *   strict-origin-when-cross-origin (SecurityHeaders) sends the full address within this site.
 * - Only the pages in PLACES count, and only on this site. Anything else (an edit form, this same
 *   page after saving, another website, no Referer at all) shows no link: the breadcrumb is enough.
 * - Also no link when it would point at exactly the breadcrumb's page: the same link twice.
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
        'reports.show' => 'report',
    ];

    public ?string $url = null;

    public ?string $label = null;

    /** @param  string  $parent  where the page's breadcrumb already leads, e.g. route('customers.index') */
    public function __construct(Request $request, private string $parent)
    {
        $from = (string) $request->headers->get('referer');

        // Same site only, and not this page again.
        if (! str_starts_with($from, $request->root().'/') || strtok($from, '?') === $request->url()) {
            return;
        }

        try {
            $name = Route::getRoutes()->match(Request::create($from))->getName();
        } catch (HttpException) {
            return; // Not a page of this app.
        }

        if (isset(self::PLACES[$name])) {
            [$this->url, $this->label] = [$from, self::PLACES[$name]];
        }
    }

    public function shouldRender(): bool
    {
        return $this->url !== null && $this->url !== $this->parent;
    }

    public function render(): View
    {
        return view('components.back-link');
    }
}

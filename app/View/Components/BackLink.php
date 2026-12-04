<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * "← Back to …" at the top of a detail page (a customer, a ticket), so you return to where you came from:
 * open a customer from the filtered interaction log and Back takes you to that same filtered list.
 *
 * Where you came from is the session's previous URL (Laravel keeps it for every GET page).
 * It is only used if it is one of the list pages below, on this site; anything else
 * (an edit form, the same page after saving, another site) falls back to the page's own list.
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

    public string $url;

    public string $label;

    public function __construct(Request $request, string $fallback, string $fallbackLabel)
    {
        [$this->url, $this->label] = $this->cameFrom($request) ?? [$fallback, $fallbackLabel];
    }

    /** @return array{string, string}|null */
    private function cameFrom(Request $request): ?array
    {
        $previous = url()->previous();

        // Same site only, and not this page again (after saving a form you land back here).
        if (! str_starts_with($previous, $request->root().'/') || strtok($previous, '?') === $request->url()) {
            return null;
        }

        try {
            $name = Route::getRoutes()->match(Request::create($previous))->getName();
        } catch (HttpException) {
            return null; // Not a page of this app any more.
        }

        return isset(self::PLACES[$name]) ? [$previous, self::PLACES[$name]] : null;
    }

    public function render(): View
    {
        return view('components.back-link');
    }
}

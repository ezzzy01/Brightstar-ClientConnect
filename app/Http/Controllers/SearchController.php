<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GET /search?q=  The search box in the top bar: customers and tickets on one page.
 * It reuses the list filters (Customer::search, Ticket::filter), so the rules live in one place,
 * including "only admins search by ID number".
 */
class SearchController extends Controller
{
    /** Results shown per group; "All N" links to the full list with the same search. */
    private const PER_GROUP = 8;

    public function __invoke(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $searchIdNumbers = $request->user()->can('view-sensitive-data');

        if ($term === '') {
            return view('search.index', ['term' => '', 'searchIdNumbers' => $searchIdNumbers]);
        }

        $customers = Customer::search($term, $searchIdNumbers);

        // Title or customer name (the tickets list filter), or a ticket number: "#39" or "39".
        $tickets = Ticket::query()->where(function ($query) use ($term) {
            $query->filter(['q' => $term]);

            if (preg_match('/^#?(\d{1,9})$/', $term, $match)) {
                $query->orWhere('id', (int) $match[1]);
            }
        });

        // count() runs on a copy of the query, so the same query then fetches the first rows.
        return view('search.index', [
            'term' => $term,
            'searchIdNumbers' => $searchIdNumbers,
            'customerCount' => $customers->count(),
            'customers' => $customers->orderBy('name')->limit(self::PER_GROUP)->get(),
            'ticketCount' => $tickets->count(),
            'tickets' => $tickets->with('customer')->latest()->limit(self::PER_GROUP)->get(),
        ]);
    }
}

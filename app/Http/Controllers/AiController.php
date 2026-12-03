<?php

namespace App\Http\Controllers;

use App\Exceptions\AiUnavailable;
use App\Models\Customer;
use App\Models\Ticket;
use App\Services\CustomerInsights;
use App\Services\TicketTriage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * JSON endpoints called with fetch() from the customer page and the ticket form.
 * Rate-limited in routes/web.php (a local model is slow and shared by everyone).
 */
class AiController extends Controller
{
    /** POST /customers/{customer}/ai-summary */
    public function customerSummary(Customer $customer, CustomerInsights $insights): JsonResponse
    {
        Gate::authorize('view', $customer);

        return $this->answer(fn () => $insights->summarise($customer));
    }

    /** POST /tickets/suggest-priority  {title, description} */
    public function suggestPriority(Request $request, TicketTriage $triage): JsonResponse
    {
        Gate::authorize('create', Ticket::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
        ]);

        return $this->answer(fn () => $triage->suggest($data['title'], $data['description']));
    }

    /** Same error shape for both: the page shows the message and carries on without AI. */
    private function answer(callable $work): JsonResponse
    {
        try {
            return response()->json($work());
        } catch (AiUnavailable $e) {
            return response()->json(['message' => $e->getMessage().' You can carry on without it.'], 503);
        }
    }
}

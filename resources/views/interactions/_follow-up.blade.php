{{-- Follow-up status for one interaction: due date badge + "Done" button, or a done tick. --}}
@if ($interaction->hasPendingFollowUp())
    <span class="inline-flex items-center gap-2">
        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->isOverdue() ? 'bg-red-50 text-red-700' : ($interaction->follow_up_on->isToday() ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-700') }}">
            {{ $interaction->isOverdue() ? 'Overdue' : ($interaction->follow_up_on->isToday() ? 'Due today' : 'Follow up') }}
            · {{ $interaction->follow_up_on->format('j M') }}
        </span>
        @can('completeFollowUp', $interaction)
            <form method="POST" action="{{ route('interactions.follow-up', $interaction) }}">
                @csrf
                @method('PATCH')
                <button class="text-xs font-medium text-indigo-700 hover:underline">Mark done</button>
            </form>
        @endcan
    </span>
@elseif ($interaction->follow_up_done_at)
    <span class="text-xs text-gray-500">✓ Followed up {{ $interaction->follow_up_done_at->format('j M') }}</span>
@endif

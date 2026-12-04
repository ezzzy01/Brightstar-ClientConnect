{{-- Follow-up status for one interaction: due date badge + "Mark as done" button, or a done tick. --}}
@if ($interaction->hasPendingFollowUp())
    <span class="inline-flex flex-wrap items-center gap-2">
        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->isOverdue() ? 'bg-bad-soft text-bad' : ($interaction->follow_up_on->isToday() ? 'bg-warn-soft text-warn' : 'bg-sunken text-ink') }}">
            {{ $interaction->isOverdue() ? 'Overdue' : ($interaction->follow_up_on->isToday() ? 'Due today' : 'Follow up') }}
            · {{ $interaction->follow_up_on->format('j M') }}
        </span>
        @can('completeFollowUp', $interaction)
            <form method="POST" action="{{ route('interactions.follow-up', $interaction) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-secondary btn-sm"><x-icon name="check" class="h-4 w-4" />Mark as done</button>
            </form>
        @endcan
    </span>
@elseif ($interaction->follow_up_done_at)
    <span class="text-xs text-muted">✓ Followed up {{ $interaction->follow_up_done_at->format('j M') }}</span>
@endif

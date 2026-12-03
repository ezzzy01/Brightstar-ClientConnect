<span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $ticket->status->badgeClasses() }}">{{ $ticket->status->label() }}</span>
<span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $ticket->priority->badgeClasses() }}">{{ $ticket->priority->label() }}</span>

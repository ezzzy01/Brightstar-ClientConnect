{{-- The top of every page (inside the header band of layouts/app): the page's one h1, a small red-star label
     or a "← Back to …" button above it, and its buttons on the right.
       <x-page-header eyebrow="Tickets" heading="Helpdesk tickets">                  a page in the sidebar
       <x-page-header :back="route('tickets.index')" heading="New ticket">         a page inside one
     back: the page to return to if we can't tell where you came from (components/back-link).
     A page inside another has the Back button and nothing else to go back with: one obvious way, in words.
     Slot: text under the heading (a date, badges). Named slots: actions (buttons), media (an avatar on the left).
     Pass names from the database with ":" (:heading="$customer->name"), so Blade escapes them once, here. --}}
@props(['heading', 'eyebrow' => null, 'back' => null])

@if ($back)
    <x-back-link :parent="$back" />
@endif

<div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
    <div class="flex min-w-0 items-center gap-4">
        {{ $media ?? '' }}
        <div class="min-w-0">
            @if ($eyebrow && ! $back)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="{{ $back ? '' : 'mt-1.5' }} text-2xl font-bold tracking-tight text-ink [overflow-wrap:anywhere] sm:text-3xl">{{ $heading }}</h1>
            {{ $slot }}
        </div>
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>

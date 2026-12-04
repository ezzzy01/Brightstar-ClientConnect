{{-- The top of every page (inside the header band of layouts/app): the page's one h1, a small red-star label
     or a breadcrumb above it, and its buttons on the right.
       <x-page-header eyebrow="Tickets" heading="Helpdesk tickets">                     a page in the sidebar
       <x-page-header :crumbs="[['Tickets', route('tickets.index')]]" heading="New ticket">   a page inside one
     Slot: text under the heading (a date, badges). Named slots: actions (buttons), media (an avatar on the left).
     back: the page the breadcrumb leads to, e.g. :back="route('customers.index')". Turns on the ← button
     (components/back-link), which appears only when you came from somewhere else, such as the interaction log.
     Pass names from the database with ":" (:heading="$customer->name"), so Blade escapes them once, here. --}}
@props(['heading', 'eyebrow' => null, 'crumbs' => [], 'back' => null])

<div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
    <div class="flex min-w-0 items-center gap-4">
        @if ($back)
            <x-back-link :parent="$back" />
        @endif
        {{ $media ?? '' }}
        <div class="min-w-0">
            @if ($crumbs)
                <nav aria-label="Breadcrumb">
                    <ol class="crumbs">
                        @foreach ($crumbs as [$label, $url])
                            <li><a href="{{ $url }}">{{ $label }}</a></li>
                        @endforeach
                    </ol>
                </nav>
            @elseif ($eyebrow)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-ink [overflow-wrap:anywhere] sm:text-3xl">{{ $heading }}</h1>
            {{ $slot }}
        </div>
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>

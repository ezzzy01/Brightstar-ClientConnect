{{-- Top bar: menu button (below 1280px), search, light / dark switch, account menu.
     Sticks to the top while the page scrolls. --}}
@php($me = auth()->user())
<div class="sticky top-1 z-20 border-b border-line bg-surface">
    <div class="flex h-16 items-center gap-2 px-4 sm:gap-3 sm:px-6 lg:px-8">
        <button type="button" x-ref="menuButton" @click="nav = true; $nextTick(() => $refs.closeMenu.focus())"
                class="icon-btn -ms-2 xl:hidden" aria-controls="sidebar" :aria-expanded="nav.toString()">
            <span class="sr-only">Open menu</span>
            <x-icon name="menu" class="h-6 w-6" />
        </button>

        @if ($me->isApproved())
            {{-- A normal GET form: the search goes in the URL (/search?q=...), so it can be bookmarked or shared.
                 Press "/" anywhere to jump here (resources/js/app.js). --}}
            <form method="GET" action="{{ route('search') }}" role="search" class="min-w-0 flex-1 sm:max-w-md lg:max-w-lg">
                <label for="global-search" class="sr-only">Search customers and tickets</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-faint" />
                    <input id="global-search" name="q" type="search" value="{{ request()->routeIs('search') ? request()->query('q') : '' }}"
                           placeholder="Search customers, tickets…" autocomplete="off" data-search-shortcut
                           class="w-full rounded-md border-transparent bg-sunken py-2 pl-9 pr-3 text-sm sm:pr-10 text-ink placeholder:text-faint focus:border-brand focus:bg-surface focus:ring-brand">
                    <kbd class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded border border-line-strong bg-surface px-1.5 font-sans text-xs text-faint sm:block" title="Press / to search">/</kbd>
                </div>
            </form>
        @endif

        <div class="ms-auto flex items-center gap-1">
            @include('layouts.theme-switch')

            @php($initials = collect(explode(' ', $me->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join(''))
            <x-dropdown align="right" width="w-64" content-classes="bg-surface">
                <x-slot name="trigger">
                    <button type="button" class="flex items-center gap-2.5 rounded-md p-1 text-start text-sm transition hover:bg-tint focus:outline-none focus-visible:ring-2 focus-visible:ring-brand md:pe-2" aria-haspopup="menu" :aria-expanded="open.toString()">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink text-xs font-bold text-page" aria-hidden="true">{{ $initials }}</span>
                        <span class="hidden leading-tight md:block">
                            <span class="block font-semibold text-ink">{{ $me->name }}</span>
                            <span class="block text-xs text-muted">{{ $me->role->label() }}</span>
                        </span>
                        <span class="sr-only md:hidden">Account menu for {{ $me->name }}</span>
                        <x-icon name="chevron-down" class="hidden h-4 w-4 text-muted md:block" />
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="border-b border-line px-4 py-3">
                        <p class="truncate text-sm font-semibold text-ink">{{ $me->name }}</p>
                        <p class="truncate text-xs text-muted">{{ $me->email }}</p>
                    </div>
                    <div class="py-1">
                        <x-dropdown-link :href="route('profile.edit')" class="flex items-center gap-2.5">
                            <x-icon name="user" class="h-4 w-4 text-muted" />Profile
                        </x-dropdown-link>
                        {{-- Logging out changes data, so it's a POST form with a CSRF token, not a link. --}}
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2 text-start text-sm text-ink transition hover:bg-tint focus:bg-tint focus:outline-none">
                                <x-icon name="logout" class="h-4 w-4 text-muted" />Log out
                            </button>
                        </form>
                    </div>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</div>

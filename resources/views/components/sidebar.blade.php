{{-- The sidebar. Which links and counts: App\View\Components\Sidebar.
     From 1280px wide it's always on screen. Narrower, it slides in when "nav" (layouts/app) is true:
     invisible while closed, so the keyboard can't tab into links you can't see. --}}
<aside id="sidebar" aria-label="Sidebar"
       class="invisible fixed bottom-0 left-0 top-1 z-40 flex w-64 -translate-x-full flex-col bg-side text-white transition-[transform,visibility] duration-200 ease-out xl:visible xl:translate-x-0 dark:border-r dark:border-line"
       :class="{ 'invisible -translate-x-full': ! nav, 'visible translate-x-0': nav }">
    <div class="flex h-16 shrink-0 items-center border-b border-white/10 px-5">
        <a href="{{ route('dashboard') }}" class="-m-1 rounded-md p-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" aria-label="ClientConnect: go to the dashboard">
            <x-brand on-dark />
        </a>
    </div>

    {{-- Close button for the slide-in menu: just outside the panel, over the dimmed page. --}}
    <button type="button" x-ref="closeMenu" @click="nav = false; $refs.menuButton.focus()"
            class="absolute left-full top-3 ms-2 inline-flex h-10 w-10 items-center justify-center rounded-md text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white xl:hidden">
        <span class="sr-only">Close menu</span>
        <x-icon name="close" class="h-6 w-6" />
    </button>

    <nav aria-label="Main" class="flex-1 overflow-y-auto px-3 py-5">
        @if ($approved)
            <ul class="space-y-1">
                @foreach ($work as $link)
                    <li><x-sidebar-link :link="$link" /></li>
                @endforeach
            </ul>

            @if ($manage)
                <p class="mt-8 px-3 text-xs font-semibold uppercase tracking-[0.14em] text-white/50">Manage</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($manage as $link)
                        <li><x-sidebar-link :link="$link" /></li>
                    @endforeach
                </ul>
            @endif
        @else
            <p class="px-3 text-sm leading-6 text-white/70">Your account is waiting for an admin to approve it. The CRM pages appear here once it's approved.</p>
        @endif
    </nav>
</aside>

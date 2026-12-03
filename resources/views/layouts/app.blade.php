<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- $title is a slot, already escaped once: print it as it is ("$title.' · '" would escape it twice). --}}
        <title>@isset($title){{ $title }} · @endisset{{ config('app.name', 'ClientConnect') }}</title>

        {{-- Before the CSS: picks light or dark so the page never flashes the wrong colours. --}}
        <x-theme-script />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:shadow-lg">Skip to content</a>

        {{-- The blue and red Brightstar stripe across the very top, over the sidebar and the page. --}}
        <div class="brand-stripe fixed inset-x-0 top-0 z-50" aria-hidden="true"></div>

        {{-- nav: is the menu open on a narrower screen? From 1280px the sidebar is always there.
             While it's open the page behind is "inert" (no clicks, no tabbing into it), and Escape
             closes it and puts the focus back on the menu button. --}}
        <div x-data="{ nav: false }"
             x-effect="document.body.classList.toggle('overflow-hidden', nav)"
             @keydown.escape.window="if (nav) { nav = false; $refs.menuButton.focus() }"
             class="min-h-screen bg-page pt-1">
            <x-sidebar />

            <div x-show="nav" x-transition.opacity @click="nav = false" class="fixed inset-0 z-30 bg-black/50 xl:hidden" style="display: none;" aria-hidden="true"></div>

            <div class="flex min-h-[calc(100vh-0.25rem)] flex-col xl:pl-64" :inert="nav">
                @include('layouts.topbar')

                @isset($header)
                    <header class="border-b border-line bg-surface">
                        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main id="main" class="flex-1">
                    {{-- One-time message after save/delete: ->with('status', '...') in a controller --}}
                    @if (session('status'))
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            <div role="status" class="flex items-center gap-2 rounded-lg border border-good/25 bg-good-soft px-4 py-3 text-sm font-medium text-good">
                                <x-icon name="check" class="h-4 w-4" />
                                {{ session('status') }}
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-confirm-dialog />
    </body>
</html>

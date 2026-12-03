<!DOCTYPE html>
{{-- Error pages: 403, 404, 419, 429, 500, 503, and 4xx / 5xx for any other code. A layout of their own instead of
     layouts/app, because they must work for visitors who aren't signed in, before a session exists (an unknown
     address is a 404 before any middleware runs) and while the database is down. So nothing here reads the
     database or the session: only config, routes and the request. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <title>@yield('heading') · {{ config('app.name', 'ClientConnect') }}</title>

        <x-theme-script />
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased">
        @php
            // "Go back" only to a page of this site, read from the Referer header (not the session: see above).
            $previous = (string) request()->headers->get('referer');
            $back = str_starts_with($previous, url('/').'/') && $previous !== url()->full() ? $previous : null;
        @endphp
        <div class="flex min-h-screen flex-col bg-page">
            <div class="brand-stripe" aria-hidden="true"></div>
            <header class="px-6 py-5 sm:px-10">
                <a href="{{ route('dashboard') }}" class="inline-flex rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand" aria-label="ClientConnect: go to the dashboard">
                    <x-brand />
                </a>
            </header>

            <main class="flex flex-1 items-center px-6 pb-24 pt-10 sm:px-10">
                <div class="mx-auto w-full max-w-xl">
                    <p class="eyebrow">Error @yield('code')</p>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-ink sm:text-4xl">@yield('heading')</h1>
                    <div class="mt-4 space-y-3 text-base leading-7 text-muted">
                        @yield('message')
                    </div>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to the dashboard</a>
                        @if ($back)
                            <a href="{{ $back }}" class="btn btn-secondary">Go back</a>
                        @endif
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>

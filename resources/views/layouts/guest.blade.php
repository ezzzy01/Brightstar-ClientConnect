<!DOCTYPE html>
{{-- Sign-in pages. Light or dark like the rest of the app (components/theme-script.blade.php). --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <meta name="theme-color" content="#f4f5f7" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@isset($heading){{ Str::of($heading)->stripTags()->toHtmlString() }} · @endisset{{ config('app.name', 'ClientConnect') }}</title>

        <x-theme-script />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            {{-- Left: brand panel (wide screens only). Always dark, like the Brightstar Insights hero. --}}
            <aside class="relative hidden overflow-hidden bg-side text-white lg:flex lg:flex-col">
                <div class="brand-stripe" aria-hidden="true"></div>
                <img src="/img/brand/star.svg" alt="" aria-hidden="true" class="pointer-events-none absolute -right-24 -bottom-20 w-[26rem] opacity-[0.07]">
                <div class="flex flex-1 flex-col justify-between p-12 xl:p-16">
                    <x-brand on-dark size="lg" />

                    <div class="max-w-md">
                        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-star-on-dark">Customer relationships</p>
                        <h2 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight xl:text-5xl">Every customer, call and ticket in one place.</h2>
                        <ul class="mt-8 space-y-4 text-base text-white/75">
                            @foreach (['Customer records with the full history of calls, emails, meetings and WhatsApp', 'Helpdesk tickets with priorities and a support queue', 'Reports in CSV and PDF, and a live dashboard'] as $point)
                                <li class="flex gap-3">
                                    <img src="/img/brand/star.svg" alt="" aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0">
                                    <span>{{ $point }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="text-sm text-white/50">Demo system: all customer data is made up.</p>
                </div>
            </aside>

            {{-- Right: the form. --}}
            <main class="flex min-h-screen flex-col bg-page lg:min-h-0">
                <div class="brand-stripe lg:hidden" aria-hidden="true"></div>
                <div class="flex flex-1 items-center justify-center px-5 py-10 sm:px-8">
                    <div class="w-full max-w-md">
                        <a href="/" class="mb-8 inline-flex lg:hidden"><x-brand /></a>

                        @isset($heading)
                            <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $heading }}</h1>
                        @endisset
                        @isset($intro)
                            <p class="mt-2 text-sm text-muted">{{ $intro }}</p>
                        @endisset

                        <div class="mt-8 rounded-2xl border border-line bg-surface p-6 shadow-card sm:p-8">
                            {{ $slot }}
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>

<!DOCTYPE html>
{{-- Sign-in page for the Mailpit test inbox (served on :8025 through mailpit-gate). Brightstar theme, light / dark. --}}
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <meta name="theme-color" content="#f4f5f7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
    <title>Sign in · Test inbox</title>
    <x-theme-script />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans antialiased">
    <div class="brand-stripe" aria-hidden="true"></div>
    <main class="flex min-h-[calc(100vh-4px)] items-center justify-center px-5 py-10">
        <div class="w-full max-w-sm">
            <x-brand />

            <div class="mt-8 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-soft text-brand-text" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                    </svg>
                </span>
                <div>
                    <p class="eyebrow">Developer tool</p>
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink">Test inbox</h1>
                </div>
            </div>
            <p class="mt-3 text-sm text-muted">Mailpit catches the emails ClientConnect sends while developing: password resets, verification and approvals.</p>

            <form method="POST" action="/_gate/login" class="card mt-6 grid gap-5 p-6">
                @csrf
                @if ($errors->any())
                    <p class="rounded-lg bg-bad-soft px-3 py-2 text-sm font-medium text-bad" role="alert">{{ $errors->first() }}</p>
                @endif
                <div>
                    <x-input-label for="username" value="Username" />
                    <x-text-input id="username" name="username" type="text" class="mt-1.5 block w-full" :value="old('username')" required autofocus autocomplete="username" />
                </div>
                <div>
                    <x-input-label for="password" value="Password" />
                    <x-text-input id="password" name="password" type="password" class="mt-1.5 block w-full" required autocomplete="current-password" />
                </div>
                <x-primary-button class="w-full py-2.5">Sign in</x-primary-button>
            </form>

            <p class="mt-4 text-center text-xs text-faint">Login: <code class="text-muted">MAILPIT_USER</code> / <code class="text-muted">MAILPIT_PASSWORD</code> in <code class="text-muted">.env</code></p>
        </div>
    </main>
</body>
</html>

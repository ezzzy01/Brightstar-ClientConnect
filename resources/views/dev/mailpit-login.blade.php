<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Test inbox</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-900 font-sans antialiased flex items-center justify-center p-6">
    <main class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-teal-500/15 text-teal-300">
                <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                </svg>
            </div>
            <h1 class="text-xl font-semibold text-white">Test inbox</h1>
            <p class="mt-1 text-sm text-slate-400">Mailpit catches the emails ClientConnect sends while developing.</p>
        </div>

        <form method="POST" action="/_gate/login" class="space-y-4 rounded-xl bg-slate-800 p-6 shadow-lg ring-1 ring-white/10">
            @csrf
            @if ($errors->any())
                <p class="rounded-md bg-red-500/10 px-3 py-2 text-sm text-red-300" role="alert">{{ $errors->first() }}</p>
            @endif
            <div>
                <label for="username" class="block text-sm font-medium text-slate-300">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                       class="mt-1 block w-full rounded-md border-slate-600 bg-slate-900 text-white focus:border-teal-400 focus:ring-teal-400">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="mt-1 block w-full rounded-md border-slate-600 bg-slate-900 text-white focus:border-teal-400 focus:ring-teal-400">
            </div>
            <button type="submit" class="w-full rounded-md bg-teal-500 px-4 py-2 font-semibold text-slate-900 hover:bg-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-300 focus:ring-offset-2 focus:ring-offset-slate-800">
                Sign in
            </button>
        </form>
        <p class="mt-4 text-center text-xs text-slate-500">Login: <code>MAILPIT_USER</code> / <code>MAILPIT_PASSWORD</code> in <code>.env</code></p>
    </main>
</body>
</html>

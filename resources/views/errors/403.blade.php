<x-app-layout>
    <div class="py-16">
        <div class="max-w-xl mx-auto px-4 text-center">
            <p class="text-sm font-semibold text-indigo-700">403 · Forbidden</p>
            <h1 class="mt-2 text-2xl font-semibold text-gray-900">You don't have permission to do that</h1>
            <p class="mt-3 text-gray-600">
                Your role is <strong>{{ auth()->user()?->role?->label() ?? 'guest' }}</strong>.
                {{ $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : 'Ask an admin if you need access.' }}
            </p>
            <a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}" class="mt-6 inline-block text-indigo-700 underline">Go back</a>
        </div>
    </div>
</x-app-layout>

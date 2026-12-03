<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('customers.index') }}" class="text-sm text-gray-500 hover:underline">← Customers</a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $customer->name }}</h2>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('customers.edit', $customer) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                    Edit
                </a>
                <form method="POST" action="{{ route('customers.destroy', $customer) }}"
                      onsubmit="return confirm('Delete {{ addslashes($customer->name) }}? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Delete</x-danger-button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 text-sm">
                    <div><dt class="text-gray-500">Phone</dt><dd class="mt-1 font-medium">{{ $customer->phone }}</dd></div>
                    <div><dt class="text-gray-500">Email</dt><dd class="mt-1 font-medium">
                        @if ($customer->email)<a href="mailto:{{ $customer->email }}" class="text-indigo-700 hover:underline">{{ $customer->email }}</a>@else — @endif
                    </dd></div>
                    <div><dt class="text-gray-500">ID number</dt><dd class="mt-1 font-medium">{{ $customer->id_number ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Added</dt><dd class="mt-1">{{ $customer->created_at->format('j M Y, g:i a') }}@if ($customer->creator) by {{ $customer->creator->name }}@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Address</dt><dd class="mt-1 whitespace-pre-line">{{ $customer->address ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Notes</dt><dd class="mt-1 whitespace-pre-line">{{ $customer->notes ?? '—' }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>

{{-- Shared by create and edit. Needs $ticket, $customers, $staff. --}}
@php($select = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500')
<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input-label for="customer_id" value="Customer *" />
        <select id="customer_id" name="customer_id" required class="{{ $select }}">
            <option value="">Choose a customer…</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected((int) old('customer_id', $ticket->customer_id) === $customer->id)>{{ $customer->name }} · {{ $customer->phone }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="title" value="Title *" />
        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $ticket->title)" required maxlength="200" placeholder="e.g. Laptop won't power on" />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="description" value="Description *" />
        <textarea id="description" name="description" rows="5" required maxlength="10000" class="{{ $select }}">{{ old('description', $ticket->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    @can('update', $ticket->exists ? $ticket : App\Models\Ticket::class)
    <div>
        <x-input-label for="status" value="Status *" />
        <select id="status" name="status" required class="{{ $select }}">
            @foreach (\App\Enums\TicketStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(old('status', $ticket->status->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>
    @endcan

    <div>
        <x-input-label for="priority" value="Priority *" />
        <select id="priority" name="priority" required class="{{ $select }}">
            @foreach (\App\Enums\TicketPriority::cases() as $priority)
                <option value="{{ $priority->value }}" @selected(old('priority', $ticket->priority->value) === $priority->value)>{{ $priority->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('priority')" class="mt-2" />
        @if (config('services.ollama.enabled'))
            <div data-ai-priority data-url="{{ route('ai.suggest-priority') }}" class="mt-2">
                <button type="button" class="text-sm font-medium text-indigo-700 hover:underline disabled:opacity-50">Suggest with AI</button>
                <p data-ai-note class="mt-1 text-sm text-gray-600" aria-live="polite"></p>
            </div>
        @endif
    </div>

    @can('update', $ticket->exists ? $ticket : App\Models\Ticket::class)
    <div class="sm:col-span-2">
        <x-input-label for="assigned_to" value="Assign to" />
        <select id="assigned_to" name="assigned_to" class="{{ $select }}">
            <option value="">Unassigned</option>
            @foreach ($staff as $member)
                <option value="{{ $member->id }}" @selected((int) old('assigned_to', $ticket->assigned_to) === $member->id)>{{ $member->name }} ({{ $member->role->label() }})</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('assigned_to')" class="mt-2" />
    </div>
    @else
        <p class="sm:col-span-2 text-sm text-gray-600">New tickets start as <strong>Open</strong> and the support team assigns them.</p>
    @endcan
</div>

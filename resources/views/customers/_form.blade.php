{{-- Shared by create and edit. old() refills the field after a validation error. --}}
<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input-label for="name" value="Name *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $customer->name)" required maxlength="150" autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" value="Phone *" />
        <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $customer->phone)" required maxlength="20" placeholder="012-345 6789" />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $customer->email)" maxlength="255" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="id_number" value="ID number (MyKad / passport)" />
        @if ($customer->id_number && auth()->user()->cannot('view-sensitive-data'))
            {{-- A saved IC number is shown in full and changed by admins only. A disabled field is not
                 sent with the form, and CustomerRequest drops id_number for non-admins anyway. --}}
            <x-text-input id="id_number" class="mt-1 block w-full tabular-nums" :value="$customer->maskedIdNumber()" disabled aria-describedby="id_number_note" />
            <p id="id_number_note" class="mt-2 text-xs text-muted">Only an admin can see or change the full ID number.</p>
        @else
            <x-text-input id="id_number" name="id_number" class="mt-1 block w-full" :value="old('id_number', $customer->id_number)" maxlength="20" placeholder="900101-14-5678" />
            <x-input-error :messages="$errors->get('id_number')" class="mt-2" />
        @endif
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="address" value="Address" />
        <textarea id="address" name="address" rows="3" maxlength="1000"
                  class="field mt-1 block w-full">{{ old('address', $customer->address) }}</textarea>
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notes" />
        <textarea id="notes" name="notes" rows="4" maxlength="5000"
                  class="field mt-1 block w-full">{{ old('notes', $customer->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>
</div>

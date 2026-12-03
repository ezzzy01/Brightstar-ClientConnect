{{-- Shared by "log interaction" (customer page) and "edit interaction". Needs $interaction. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <x-input-label for="type" value="Type *" />
        <select id="type" name="type" required class="field mt-1 block w-full">
            @foreach (\App\Enums\InteractionType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $interaction->type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="occurred_at" value="Date and time *" />
        <x-text-input id="occurred_at" name="occurred_at" type="datetime-local" class="mt-1 block w-full" required
                      :value="old('occurred_at', ($interaction->occurred_at ?? now())->format('Y-m-d\TH:i'))" />
        <x-input-error :messages="$errors->get('occurred_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="follow_up_on" value="Follow up on" />
        <x-text-input id="follow_up_on" name="follow_up_on" type="date" class="mt-1 block w-full"
                      :value="old('follow_up_on', $interaction->follow_up_on?->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('follow_up_on')" class="mt-2" />
    </div>
    <div class="sm:col-span-3">
        <x-input-label for="notes" value="Notes *" />
        <textarea id="notes" name="notes" rows="3" required maxlength="5000" placeholder="What was discussed? What's next?"
                  class="field mt-1 block w-full">{{ old('notes', $interaction->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>
</div>

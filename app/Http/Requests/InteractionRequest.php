<?php

namespace App\Http\Requests;

use App\Enums\InteractionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InteractionRequest extends FormRequest
{
    /** Anyone can log a new interaction; editing one asks InteractionPolicy@update. */
    public function authorize(): bool
    {
        $interaction = $this->route('interaction');

        return $interaction ? $this->user()->can('update', $interaction) : true;
    }

    public function rules(): array
    {
        // On edit, an old follow-up date that wasn't changed is fine even if it's now in the past.
        $unchanged = $this->input('follow_up_on') !== null
            && $this->input('follow_up_on') === $this->route('interaction')?->follow_up_on?->toDateString();

        return [
            'type' => ['required', Rule::enum(InteractionType::class)], // must be one of the enum values
            'occurred_at' => ['required', 'date'],
            'notes' => ['required', 'string', 'max:5000'],
            'follow_up_on' => $unchanged
                ? ['nullable', 'date']
                : ['nullable', 'date', 'after_or_equal:'.today()->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'follow_up_on.after_or_equal' => 'The follow-up date cannot be in the past.',
        ];
    }

    public function attributes(): array
    {
        return ['occurred_at' => 'date and time', 'follow_up_on' => 'follow-up date'];
    }
}

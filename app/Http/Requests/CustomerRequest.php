<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validation for both "add customer" and "edit customer".
 * If a rule fails, Laravel sends the user back to the form with the errors
 * and the old input, and the controller code never runs.
 */
class CustomerRequest extends FormRequest
{
    /** "Already taken" answers a non-admin may get per hour before ID numbers are refused. */
    public const TAKEN_ID_NUMBERS_PER_HOUR = 5;

    /**
     * Checked BEFORE validation: a user who may not save gets 403, without learning
     * anything from validation messages. Asks CustomerPolicy create/update.
     */
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer
            ? $this->user()->can('update', $customer)
            : $this->user()->can('create', Customer::class);
    }

    public function rules(): array
    {
        // On edit, the route has a {customer}; ignore that row in the unique checks,
        // otherwise saving a customer without changing the email would fail.
        $customer = $this->route('customer');
        $customerId = $customer?->id;

        // A saved IC number can only be changed by an admin (gate view-sensitive-data). For anyone
        // else the field is excluded from the validated data, so even a hand-made request can't
        // change it. Staff can still fill it in when the customer doesn't have one yet.
        $idNumberLocked = filled($customer?->id_number) && $this->user()->cannot('view-sensitive-data');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers')->ignore($customerId)],
            'id_number' => $idNumberLocked
                ? ['exclude']
                : ['bail', 'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', $this->guessingGuard(), Rule::unique('customers')->ignore($customerId)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * IC numbers are unique, so "Another customer already has this ID number" tells the person typing
     * that the number belongs to someone. Admins may know that. For everyone else those answers are
     * counted (see failedValidation): after 5 in an hour, this rule refuses every ID number from them,
     * taken or not, so the answer no longer depends on the number and guessing stops. Because of
     * 'bail', the unique check doesn't even run then. An empty ID number is always fine.
     */
    private function guessingGuard(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $key = $this->takenIdNumbersKey();

            if ($this->user()->cannot('view-sensitive-data') && RateLimiter::tooManyAttempts($key, self::TAKEN_ID_NUMBERS_PER_HOUR)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                $fail('Too many ID numbers you entered already belong to other customers. '
                    ."Save without one, ask an admin, or try again in {$minutes} ".Str::plural('minute', $minutes).'.');
            }
        };
    }

    /** Runs when validation fails, just before Laravel sends the user back to the form. */
    protected function failedValidation(Validator $validator): void
    {
        $taken = isset($validator->failed()['id_number']['Unique']);

        if ($taken && $this->user()->cannot('view-sensitive-data')) {
            RateLimiter::hit($this->takenIdNumbersKey(), 3600);
            // Who and how often, never the number itself: IC numbers stay out of logs.
            Log::warning('Customer form: an ID number that already belongs to a customer', [
                'user_id' => $this->user()->id,
                'this_hour' => RateLimiter::attempts($this->takenIdNumbersKey()),
            ]);
        }

        parent::failedValidation($validator);
    }

    private function takenIdNumbersKey(): string
    {
        return 'taken-id-numbers:'.$this->user()->id;
    }

    public function messages(): array
    {
        return [
            'id_number.regex' => 'The ID number may only contain letters, numbers and dashes.',
            'id_number.unique' => 'Another customer already has this ID number.',
            'email.unique' => 'Another customer already uses this email.',
            'phone.regex' => 'Enter a valid phone number, e.g. 012-345 6789 or +6012 345 6789.',
        ];
    }
}

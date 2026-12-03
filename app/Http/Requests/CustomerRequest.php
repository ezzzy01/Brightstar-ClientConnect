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
    /** ID-number checks a non-admin may make per hour (see idNumberCheckLimit). Honest use stays far below. */
    public const ID_NUMBER_CHECKS_PER_HOUR = 30;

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
                : ['bail', 'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', $this->idNumberCheckLimit(), Rule::unique('customers')->ignore($customerId)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * IC numbers are unique, so every ID number typed into this form asks the database "does someone
     * have this one?". "Another customer already has this ID number" means yes, even on a form left
     * invalid on purpose so that nothing is saved. Admins may know the answer. Anyone else gets 30
     * checks an hour, then every ID number is refused, taken or not: guessing a hidden number (about
     * 22,000 tries when the birth year is known) takes weeks instead of minutes, and shows in the log.
     * Because of 'bail', the unique check doesn't run once this fails. An empty ID number is never
     * checked, so a customer can always be saved without one.
     */
    private function idNumberCheckLimit(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if ($this->user()->can('view-sensitive-data')) {
                return;
            }

            // Count first, then compare. hit() adds 1 in a single atomic step and returns the new total,
            // so 100 requests sent at the same moment can't all pass a check before any of them is counted.
            $key = 'id-number-checks:'.$this->user()->id;

            if (RateLimiter::hit($key, 3600) > self::ID_NUMBER_CHECKS_PER_HOUR) {
                Log::warning('Customer form: ID number refused after too many checks this hour', ['user_id' => $this->user()->id]);
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                $fail("You've checked too many ID numbers this hour. Save the customer without one, ask an admin, "
                    ."or try again in {$minutes} ".Str::plural('minute', $minutes).'.');
            }
        };
    }

    /** Runs when validation fails, just before Laravel sends the user back to the form. */
    protected function failedValidation(Validator $validator): void
    {
        // A taken number is worth a line in the log: who, never the number (IC numbers stay out of logs).
        if (isset($validator->failed()['id_number']['Unique']) && $this->user()->cannot('view-sensitive-data')) {
            Log::warning('Customer form: an ID number that already belongs to a customer', ['user_id' => $this->user()->id]);
        }

        parent::failedValidation($validator);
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

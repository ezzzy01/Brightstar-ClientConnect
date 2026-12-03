<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for both "add customer" and "edit customer".
 * If a rule fails, Laravel sends the user back to the form with the errors
 * and the old input, and the controller code never runs.
 */
class CustomerRequest extends FormRequest
{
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
        $customerId = $this->route('customer')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers')->ignore($customerId)],
            'id_number' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('customers')->ignore($customerId)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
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

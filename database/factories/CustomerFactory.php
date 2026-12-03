<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake but realistic Malaysian customers (APP_FAKER_LOCALE=ms_MY).
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // MyKad is 12 digits, written as YYMMDD-PB-###G
            'id_number' => preg_replace('/^(\d{6})(\d{2})(\d{4})$/', '$1-$2-$3', fake()->unique()->myKadNumber()),
            'phone' => fake()->mobileNumber(),
            'address' => fake()->address(),
            'notes' => fake()->optional(0.4)->randomElement([
                'Prefers WhatsApp over calls.',
                'Corporate buyer, asks for quotations by email.',
                'Gaming PC builder, interested in new GPUs.',
                'Bought a laptop last year, warranty until next year.',
                'Call after 6 pm.',
            ]),
        ];
    }
}

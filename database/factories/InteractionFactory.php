<?php

namespace Database\Factories;

use App\Enums\InteractionType;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interaction>
 */
class InteractionFactory extends Factory
{
    private const NOTES = [
        'call' => ['Asked about RTX 5070 stock, said will check next week.', 'Called to confirm laptop repair is ready for pickup.', 'Enquired about trade-in value for old desktop.', 'Follow-up on quotation, wants a 5% discount.'],
        'email' => ['Sent quotation for 10 office PCs.', 'Emailed warranty claim form.', 'Replied with monitor specs comparison.', 'Sent invoice and delivery date.'],
        'meeting' => ['Visited Low Yat showroom, tested gaming laptops.', 'Met IT manager to discuss bulk order for new branch.', 'Walk-in: custom PC build consultation.'],
        'whatsapp' => ['Sent photos of the build, customer approved.', 'Customer asked if the price includes installation.', 'Shared promo for year-end sale.'],
    ];

    public function definition(): array
    {
        $type = fake()->randomElement(InteractionType::cases());

        return [
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'type' => $type,
            // Shop hours: a day in the last 90 days, between 9:00 and 18:59.
            'occurred_at' => now()->subDays(random_int(1, 90))->setTime(random_int(9, 18), fake()->randomElement([0, 15, 30, 45])),
            'notes' => fake()->randomElement(self::NOTES[$type->value]),
            'follow_up_on' => null,
        ];
    }

    /** A recent interaction (last 10 days) whose follow-up falls between 5 days ago and next week. */
    public function withRealisticFollowUp(): static
    {
        return $this->state(function () {
            $occurred = now()->subDays(random_int(1, 10))->setTime(random_int(9, 18), 0);

            return [
                'occurred_at' => $occurred,
                'follow_up_on' => $occurred->copy()->addDays(random_int(2, 14))->min(today()->addWeek())->toDateString(),
            ];
        });
    }

    /** A follow-up that is still open, due $daysFromNow (negative = overdue). */
    public function followUp(int $daysFromNow = 3): static
    {
        return $this->state(fn () => ['follow_up_on' => today()->addDays($daysFromNow)]);
    }
}

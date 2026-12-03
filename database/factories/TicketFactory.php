<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    private const ISSUES = [
        ['Laptop won\'t power on after update', 'Customer says the laptop shows a black screen after a BIOS update. Bought 4 months ago, under warranty.'],
        ['GPU artifacts in games', 'New graphics card shows coloured lines in games. Customer already reinstalled drivers.'],
        ['Wrong RAM delivered', 'Ordered 2x16GB DDR5 6000, received DDR4. Needs exchange.'],
        ['Monitor dead pixel claim', '27" monitor has 3 dead pixels near the centre. Asking about the pixel policy.'],
        ['Custom PC build delayed', 'Build promised for last Friday, customer asking for a new date.'],
        ['Refund status enquiry', 'Returned a keyboard 10 days ago, refund not received yet.'],
        ['Printer not detected on Wi-Fi', 'Office printer bought from us disconnects from the network every day.'],
        ['Quotation for 20 office PCs', 'Company wants a formal quotation with on-site installation.'],
        ['Windows activation error', 'Pre-installed Windows shows "not activated" after motherboard repair.'],
        ['SSD running slow', 'NVMe SSD speed dropped to 300 MB/s. Customer sent CrystalDiskMark screenshot.'],
        ['Warranty claim for power supply', 'PSU makes a clicking noise and the PC restarts randomly.'],
        ['Data recovery request', 'External hard disk not detected, customer needs photos recovered.'],
    ];

    public function definition(): array
    {
        [$title, $description] = fake()->randomElement(self::ISSUES);

        return [
            'customer_id' => Customer::factory(),
            'title' => $title,
            'description' => $description,
            'status' => TicketStatus::Open,
            'priority' => fake()->randomElement(TicketPriority::cases()),
            'assigned_to' => null,
            'created_by' => null,
            'created_at' => now()->subDays(random_int(0, 30))->setTime(random_int(9, 18), random_int(0, 59)),
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}

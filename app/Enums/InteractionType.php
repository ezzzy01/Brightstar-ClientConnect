<?php

namespace App\Enums;

/**
 * How staff were in touch with a customer. Stored as the string value in interactions.type.
 */
enum InteractionType: string
{
    case Call = 'call';
    case Email = 'email';
    case Meeting = 'meeting';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Call => 'Phone call',
            self::Email => 'Email',
            self::Meeting => 'Meeting',
            self::WhatsApp => 'WhatsApp',
        };
    }

    /** Tailwind classes for the small coloured badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Call => 'bg-brand-soft text-brand-text',   // same hues as the dashboard chart
            self::Email => 'bg-orange-50 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300',
            self::Meeting => 'bg-teal-50 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300',
            self::WhatsApp => 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
        };
    }
}

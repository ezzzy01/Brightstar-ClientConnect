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
            self::Call => 'bg-sky-50 text-sky-700',
            self::Email => 'bg-violet-50 text-violet-700',
            self::Meeting => 'bg-amber-50 text-amber-800',
            self::WhatsApp => 'bg-emerald-50 text-emerald-700',
        };
    }
}

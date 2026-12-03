<?php

namespace App\Enums;

/**
 * Where a helpdesk ticket is in its life: open -> in progress -> resolved -> closed.
 */
enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-blue-50 text-blue-700',
            self::InProgress => 'bg-amber-50 text-amber-800',
            self::Resolved => 'bg-emerald-50 text-emerald-700',
            self::Closed => 'bg-gray-100 text-gray-600',
        };
    }

    /** Still needs work (counts as "active" on the dashboard). */
    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Open, self::InProgress];
    }
}

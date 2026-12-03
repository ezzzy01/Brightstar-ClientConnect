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
            self::Open => 'bg-brand-soft text-brand-text',
            self::InProgress => 'bg-violet-50 text-violet-800 dark:bg-violet-500/15 dark:text-violet-300',
            self::Resolved => 'bg-good-soft text-good',
            self::Closed => 'bg-sunken text-muted',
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

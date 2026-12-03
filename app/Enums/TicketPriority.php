<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-sunken text-muted',
            self::Medium => 'bg-warn-soft text-warn',
            self::High => 'bg-bad-soft text-bad',
        };
    }

    /**
     * SQL to sort High first. Alphabetical order would give high, low, medium, so we map
     * each value to a number. (CASE works in MySQL and in the SQLite test database.)
     */
    public static function orderBySql(string $column = 'priority'): string
    {
        return "CASE {$column} WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END";
    }
}

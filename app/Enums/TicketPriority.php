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
            self::Low => 'bg-gray-100 text-gray-600',
            self::Medium => 'bg-orange-50 text-orange-700',
            self::High => 'bg-red-50 text-red-700',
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

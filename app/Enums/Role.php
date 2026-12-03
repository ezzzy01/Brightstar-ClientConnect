<?php

namespace App\Enums;

/**
 * The three kinds of staff account in ClientConnect.
 *
 * A "backed enum": each case is stored in the users.role column as its string value,
 * and Laravel turns it back into a Role object when the user is loaded.
 */
enum Role: string
{
    case Admin = 'admin';     // manages staff accounts and sees everything
    case Support = 'support'; // works on helpdesk tickets
    case User = 'user';       // everyday staff: customers and interactions

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Support => 'Support',
            self::User => 'Staff',
        };
    }
}

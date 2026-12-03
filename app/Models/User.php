<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// 'role' and 'approved_at' are deliberately NOT fillable: a sign-up form can't make
// itself an admin or approve itself by adding fields to the request (mass-assignment protection).
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
// MustVerifyEmail: sign-ups must click the link in their email before anything else,
// so an admin never approves an address the person doesn't actually own.
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Default values for a new User object, matching the database default,
     * so $user->role is set even before the user is saved and reloaded.
     */
    protected $attributes = [
        'role' => 'user',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'approved_at' => 'datetime',
        ];
    }

    /**
     * True if the user has any of the given roles, e.g. $user->hasRole(Role::Admin, Role::Support).
     */
    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Tickets assigned to this user. */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->whereNotNull('approved_at');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('approved_at');
    }

    /** People a ticket can be assigned to: approved admins and support staff. */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->approved()->whereIn('role', [Role::Admin, Role::Support])->orderBy('name');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }
}

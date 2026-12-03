<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Only these columns can be filled from a form. 'created_by' is set by the
// controller from the logged-in user, never from the request.
#[Fillable(['name', 'email', 'id_number', 'phone', 'address', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * The staff member who added this customer (customers.created_by -> users.id).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * One customer has many interactions (customers.id <- interactions.customer_id).
     * $customer->interactions gives them newest first.
     */
    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class)->latest('occurred_at');
    }

    protected static function booted(): void
    {
        // Don't keep an AI summary of a customer who no longer exists.
        static::deleted(fn (Customer $customer) => \App\Services\CustomerInsights::forget($customer->id));
    }

    /** A customer's helpdesk tickets, newest first. */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->latest();
    }

    /**
     * Local scope: Customer::search('ali')->get()
     * Matches name, email, phone or ID number. An empty search returns everything.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        // Grouped in one where(...) so it becomes: WHERE (name LIKE ? OR email LIKE ? ...)
        // The ? placeholders mean the search text is never pasted into the SQL (no SQL injection).
        return $query->where(function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('id_number', 'like', $like);
        });
    }
}

<?php

namespace App\Models;

use App\Services\CustomerInsights;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Only these columns can be filled from a form. 'created_by' is set by the
// controller from the logged-in user, never from the request.
#[Fillable(['name', 'email', 'id_number', 'phone', 'address', 'notes'])]
// Never part of toArray() or JSON, so an API response or a log line can't leak an IC number by accident.
#[Hidden(['id_number'])]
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
        static::deleted(fn (Customer $customer) => CustomerInsights::forget($customer->id));
    }

    /** A customer's helpdesk tickets, newest first. */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->latest();
    }

    /**
     * The ID number as non-admins see it: the last 4 letters or digits, the rest as dots, dashes
     * kept so it still reads as an IC (900101-14-5678 -> ••••••-••-5678). At least half is always
     * hidden, so a short number never shows 4 of its 6 characters.
     */
    public function maskedIdNumber(): ?string
    {
        if (blank($this->id_number)) {
            return null;
        }

        $characters = preg_match_all('/[A-Za-z0-9]/', $this->id_number);
        $toHide = max($characters - 4, (int) ceil($characters / 2));

        return preg_replace_callback('/[A-Za-z0-9]/', function (array $match) use (&$toHide) {
            return $toHide-- > 0 ? '•' : $match[0];
        }, $this->id_number);
    }

    /**
     * Local scope: Customer::search('ali')->get()
     * Matches part of a name, email or phone. With $includeIdNumber (only for users who may see
     * IC numbers) it also matches an ID number, only in full. An empty search returns everything.
     */
    public function scopeSearch(Builder $query, ?string $term, bool $includeIdNumber = false): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        // A search is a read. If a full IC number answers "found", anyone who sees only the last 4
        // digits could confirm a guessed number one search at a time (the first 6 are a birth date).
        // So only admins search by IC (the caller passes the gate result), and only in full: a part
        // like "921216" would list everyone born that day. "900101145678" also finds "900101-14-5678".
        $idNumbers = [$term];
        if (preg_match('/^(\d{6})(\d{2})(\d{4})$/', $term, $m)) {
            $idNumbers[] = "{$m[1]}-{$m[2]}-{$m[3]}";
        }

        // Grouped in one where(...) so it becomes: WHERE (name LIKE ? OR email LIKE ? ...)
        // The ? placeholders mean the search text is never pasted into the SQL (no SQL injection).
        return $query->where(function (Builder $q) use ($term, $idNumbers, $includeIdNumber) {
            $like = '%'.$term.'%';
            $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like);

            if ($includeIdNumber) {
                $q->orWhereIn('id_number', $idNumbers);
            }
        });
    }
}

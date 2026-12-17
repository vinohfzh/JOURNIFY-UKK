<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * PHASE 2 (authentication) — activation token.
 *
 * Backs the invitation flow required by the route mapping frame `Mbbu8`
 * (`activation.show`, `activation.store`) and AUTH · 03 requirement 04:
 * cryptographically random, hash-only storage, expiry, single use.
 *
 * The raw token is returned to the caller once (to be placed in the invitation
 * link) and is never persisted or logged.
 */
#[Fillable(['user_id', 'token_hash', 'expires_at', 'used_at'])]
class AccountActivationToken extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Create a fresh activation token for a user.
     *
     * Returns the model plus the raw token, which the caller must deliver to
     * the invited person. Only the hash is stored.
     */
    public static function issueFor(User $user): array
    {
        $raw = bin2hex(random_bytes(32));

        $token = static::create([
            'user_id' => $user->getKey(),
            'token_hash' => static::hash($raw),
            'expires_at' => Carbon::now()->addMinutes(
                (int) config('auth.activation.expire', 60)
            ),
        ]);

        return [$token, $raw];
    }

    /**
     * Hash a raw token for storage or lookup.
     *
     * A keyed hash is used so a leaked database alone cannot be brute-forced
     * back to valid tokens.
     */
    public static function hash(string $raw): string
    {
        return hash_hmac('sha256', $raw, (string) config('app.key'));
    }

    /**
     * Locate an unused, unexpired token by its raw value.
     */
    public static function findUsable(string $raw): ?self
    {
        return static::query()
            ->where('token_hash', static::hash($raw))
            ->whereNull('used_at')
            ->where('expires_at', '>', Carbon::now())
            ->first();
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}

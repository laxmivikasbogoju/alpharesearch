<?php

namespace App\Support;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;

/** Subscription status pill for the client header: Active / Expiring in N days / Expired / Not subscribed. */
final class SubscriptionSummary
{
    public const EXPIRING_WITHIN_DAYS = 7;

    /** @param Collection<int, Subscription> $active */
    private function __construct(
        public readonly string $state,      // active | expiring | expired | none
        public readonly string $label,
        public readonly ?int $daysRemaining,
        public readonly Collection $active,
    ) {}

    public static function for(User $user): self
    {
        $active = $user->activeSubscriptions()->with('plan')->orderBy('ends_at')->get();

        if ($active->isNotEmpty()) {
            // The client keeps access until the *last* active subscription ends.
            $days = $active->max(fn (Subscription $s) => $s->daysRemaining());

            return $days <= self::EXPIRING_WITHIN_DAYS
                ? new self('expiring', 'Expiring in '.$days.' '.str('day')->plural($days), $days, $active)
                : new self('active', 'Active', $days, $active);
        }

        return $user->subscriptions()->exists()
            ? new self('expired', 'Expired', 0, $active)
            : new self('none', 'Not subscribed', null, $active);
    }

    public function hasAccess(): bool
    {
        return in_array($this->state, ['active', 'expiring'], true);
    }

    public function pillClasses(): string
    {
        return match ($this->state) {
            'active' => 'bg-accent-50 text-accent-800 ring-accent-200',
            'expiring' => 'bg-amber-50 text-amber-900 ring-amber-200',
            'expired' => 'bg-red-50 text-red-800 ring-red-200',
            default => 'bg-sand text-ink-700 ring-sand-300',
        };
    }
}

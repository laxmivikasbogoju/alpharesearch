<?php

namespace App\Models;

use App\Services\OnboardingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends Model
{
    /** Documents a client must accept during onboarding (slug => label). Slugs match cms_pages.slug. */
    public const REQUIRED_DOCUMENTS = [
        'terms' => 'Terms of Usage',
        'mitc' => 'Most Important Terms & Conditions (MITC)',
        'investor-charter' => 'Investor Charter',
        'disclaimer' => 'Disclaimer',
    ];

    protected $fillable = ['user_id', 'document', 'version', 'ip', 'user_agent', 'accepted_at'];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // OnboardingService memoises a user's accepted consents per request; a new consent must be seen at once.
        static::created(function (Consent $consent) {
            if (app()->resolved(OnboardingService::class)) {
                app(OnboardingService::class)->forget($consent->user_id);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

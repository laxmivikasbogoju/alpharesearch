<?php

namespace App\Models;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

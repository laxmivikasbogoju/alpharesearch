<?php

namespace App\Models;

use App\Enums\LoginEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only. Retained for at least 5 years — never pruned by the scheduler. */
class LoginLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'guard', 'email_attempted', 'event', 'reason', 'ip', 'user_agent', 'browser', 'os', 'device'];

    protected function casts(): array
    {
        return ['event' => LoginEvent::class, 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Lead extends Model
{
    use LogsActivity;

    // status/admin_notes are set by staff in the admin panel; the public form passes an explicit whitelist.
    protected $fillable = ['name', 'phone', 'email', 'plan_id', 'message', 'consent', 'ip', 'user_agent', 'status', 'admin_notes'];

    protected function casts(): array
    {
        return ['status' => LeadStatus::class, 'consent' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'admin_notes'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('leads');
    }
}

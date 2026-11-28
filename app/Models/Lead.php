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

    protected $fillable = ['name', 'phone', 'email', 'plan_id', 'message', 'consent', 'ip', 'user_agent'];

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

<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Complaint extends Model
{
    use HasFactory, LogsActivity;

    public const SOURCES = [
        'direct' => 'Directly from investor',
        'scores' => 'SEBI SCORES',
        'odr' => 'SMART ODR',
        'other' => 'Other sources',
    ];

    public const CATEGORIES = [
        'service' => 'Service related',
        'refund' => 'Fees / refund',
        'research' => 'Research / recommendation',
        'kyc' => 'KYC / onboarding',
        'other' => 'Other',
    ];

    protected $fillable = [
        'user_id', 'name', 'email', 'phone', 'source', 'category', 'subject', 'description',
        'status', 'received_at', 'acknowledged_at', 'resolved_at', 'resolution', 'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'status' => ComplaintStatus::class,
            'received_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Complaint $c) {
            $c->received_at ??= now();
            $c->ticket_no ??= static::nextTicketNo();
        });
    }

    /** e.g. GRV-202611-0007 */
    public static function nextTicketNo(): string
    {
        $prefix = 'GRV-'.now()->format('Ym').'-';
        $last = static::where('ticket_no', 'like', $prefix.'%')->orderByDesc('ticket_no')->value('ticket_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [ComplaintStatus::Received, ComplaintStatus::InProgress]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class)->orderBy('created_at');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'resolution', 'resolved_at', 'assigned_to'])
            ->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('complaints');
    }
}

<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Status, verifier and invoice fields are intentionally not mass-assignable:
 * they may only be set by PaymentVerificationService (Phase 4).
 */
class Payment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id', 'plan_id', 'method', 'reference_id', 'amount', 'gst', 'total',
        'amount_paid', 'paid_on', 'screenshot_path', 'client_remarks', 'gateway_payload',
    ];

    protected $hidden = ['screenshot_path', 'invoice_path'];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'gst' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'paid_on' => 'date',
            'verified_at' => 'datetime',
            'suitability_acknowledged_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Pending);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Verified);
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function isVerified(): bool
    {
        return $this->status === PaymentStatus::Verified;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'reference_id', 'total', 'paid_on', 'verified_by', 'verified_at', 'rejection_reason', 'invoice_no'])
            ->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('payments');
    }
}

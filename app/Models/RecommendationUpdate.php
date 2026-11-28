<?php

namespace App\Models;

use App\Enums\RecommendationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Follow-up / status change / post-publish revision on a recommendation. Append-only. */
class RecommendationUpdate extends Model
{
    use LogsActivity;

    public const TYPES = ['update' => 'Update', 'status_change' => 'Status change', 'revision' => 'Revision'];

    protected $fillable = ['recommendation_id', 'type', 'status', 'note', 'changes', 'created_by'];

    protected function casts(): array
    {
        return [
            'status' => RecommendationStatus::class,
            'changes' => 'array',
        ];
    }

    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(Recommendation::class)->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(RecommendationFile::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->useLogName('recommendations');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Research report attachment. Stored on the private disk; served only via an authorised controller. */
class RecommendationFile extends Model
{
    protected $fillable = [
        'recommendation_id', 'recommendation_update_id', 'disk', 'path',
        'original_name', 'mime', 'size', 'uploaded_by',
    ];

    protected $hidden = ['path', 'disk'];

    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(Recommendation::class)->withTrashed();
    }

    public function recommendationUpdate(): BelongsTo
    {
        return $this->belongsTo(RecommendationUpdate::class);
    }
}

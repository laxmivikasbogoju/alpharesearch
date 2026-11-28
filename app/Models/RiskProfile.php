<?php

namespace App\Models;

use App\Enums\RiskCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskProfile extends Model
{
    protected $fillable = ['user_id', 'answers', 'score', 'category', 'questionnaire_version', 'ip'];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'score' => 'integer',
            'category' => RiskCategory::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

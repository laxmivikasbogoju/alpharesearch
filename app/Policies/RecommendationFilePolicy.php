<?php

namespace App\Policies;

use App\Models\RecommendationFile;
use App\Models\User;

/** A research PDF can be downloaded only by a client whose active subscription covers its (published, not withdrawn) recommendation. */
class RecommendationFilePolicy
{
    public function download(User $user, RecommendationFile $file): bool
    {
        $rec = $file->recommendation; // relation includes trashed, so check explicitly

        return $rec !== null
            && ! $rec->trashed()
            && $rec->isPublished()
            && $rec->published_at->lte(now())
            && $user->canViewRecommendation($rec);
    }
}

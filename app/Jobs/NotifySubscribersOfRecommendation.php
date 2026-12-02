<?php

namespace App\Jobs;

use App\Mail\RecommendationPublishedMail;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Emails every client whose active subscription covers a newly published recommendation.
 * The email only announces the call; levels are viewed after login (research stays behind auth).
 */
class NotifySubscribersOfRecommendation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $recommendationId) {}

    public function handle(): void
    {
        $rec = Recommendation::find($this->recommendationId);
        if (! $rec || ! $rec->isPublished()) {
            return;
        }

        User::clients()->where('is_active', true)
            ->whereHas('subscriptions', function (Builder $q) use ($rec) {
                $q->currentlyActive()->when(
                    $rec->plan_id,
                    fn (Builder $q) => $q->where('plan_id', $rec->plan_id),
                    fn (Builder $q) => $q->whereHas('plan', fn (Builder $p) => $p->where('segment', $rec->segment)),
                );
            })
            ->chunkById(100, function ($users) use ($rec) {
                foreach ($users as $user) {
                    Mail::to($user->email)->queue(new RecommendationPublishedMail($rec, $user));
                }
            });
    }
}

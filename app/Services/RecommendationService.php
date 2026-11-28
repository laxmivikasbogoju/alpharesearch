<?php

namespace App\Services;

use App\Enums\RecommendationStatus;
use App\Jobs\NotifySubscribersOfRecommendation;
use App\Models\Recommendation;
use App\Models\RecommendationFile;
use App\Models\RecommendationUpdate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use LogicException;

/**
 * Admin-side recommendation lifecycle (SEBI record keeping):
 *  - drafts are freely editable;
 *  - publish() stamps an immutable published_at;
 *  - after publishing, changes are recorded as RecommendationUpdate entries (update / status_change / revision);
 *  - withdraw() soft-deletes with a mandatory reason. Hard deletes are blocked at model level.
 */
class RecommendationService
{
    /** Fields an admin may "revise" after publishing; the original row is never changed. */
    public const REVISABLE = ['entry_low', 'entry_high', 'target1', 'target2', 'stop_loss', 'horizon'];

    public function publish(Recommendation $rec, User $admin, bool $notifySubscribers = false): void
    {
        $this->assertAdmin($admin);
        if ($rec->isPublished()) {
            throw new LogicException('This recommendation is already published.');
        }
        if ($rec->trashed()) {
            throw new LogicException('A withdrawn recommendation cannot be published.');
        }

        $rec->published_at = now();
        $rec->save();

        activity('recommendations')->performedOn($rec)->causedBy($admin)
            ->withProperties(['notify' => $notifySubscribers])->log('Recommendation published');

        if ($notifySubscribers) {
            NotifySubscribersOfRecommendation::dispatch($rec->id);
        }
    }

    /**
     * Add a follow-up to a published call. Optionally change its status and/or record revised levels.
     *
     * @param  array<string, mixed>  $revisions  field => new value (subset of REVISABLE)
     */
    public function addUpdate(
        Recommendation $rec,
        User $admin,
        string $note,
        ?RecommendationStatus $status = null,
        array $revisions = [],
        ?string $storedFilePath = null,
        ?string $originalFileName = null,
    ): RecommendationUpdate {
        $this->assertAdmin($admin);
        if (! $rec->isPublished()) {
            throw new LogicException('Drafts can be edited directly; updates apply to published recommendations.');
        }
        if (trim($note) === '') {
            throw new InvalidArgumentException('An update note is required.');
        }

        $changes = [];
        foreach (array_intersect_key($revisions, array_flip(self::REVISABLE)) as $field => $new) {
            $old = $rec->getAttribute($field);
            if ($new !== null && $new !== '' && (string) $old !== (string) $new) {
                $changes[$field] = ['old' => $old === null ? null : (string) $old, 'new' => (string) $new];
            }
        }

        $statusChanged = $status !== null && $status !== $rec->status;

        return DB::transaction(function () use ($rec, $admin, $note, $status, $statusChanged, $changes, $storedFilePath, $originalFileName) {
            $update = RecommendationUpdate::create([
                'recommendation_id' => $rec->id,
                'type' => $changes !== [] ? 'revision' : ($statusChanged ? 'status_change' : 'update'),
                'status' => $statusChanged ? $status : null,
                'note' => trim($note),
                'changes' => $changes ?: null,
                'created_by' => $admin->id,
            ]);

            if ($statusChanged) {
                $rec->status = $status; // status is not a frozen field
                $rec->save();
            }

            if ($storedFilePath) {
                $this->attachFile($rec, $admin, $storedFilePath, $originalFileName, $update);
            }

            return $update;
        });
    }

    public function withdraw(Recommendation $rec, User $admin, string $reason): void
    {
        $this->assertAdmin($admin);
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A reason is required to withdraw a recommendation.');
        }

        DB::transaction(function () use ($rec, $admin, $reason) {
            $rec->forceFill(['deleted_by' => $admin->id, 'delete_reason' => trim($reason)])->saveQuietly();
            $rec->delete();

            activity('recommendations')->performedOn($rec)->causedBy($admin)
                ->withProperties(['reason' => trim($reason)])->log('Recommendation withdrawn (soft delete)');
        });
    }

    /** Move an uploaded file (already on the private disk) under research/{id}/ and record it. */
    public function attachFile(Recommendation $rec, User $admin, string $storedPath, ?string $originalName = null, ?RecommendationUpdate $update = null): RecommendationFile
    {
        $disk = Storage::disk('local');
        $target = 'research/'.$rec->id.'/'.basename($storedPath);
        if ($storedPath !== $target) {
            $disk->move($storedPath, $target);
        }

        return RecommendationFile::create([
            'recommendation_id' => $rec->id,
            'recommendation_update_id' => $update?->id,
            'disk' => 'local',
            'path' => $target,
            'original_name' => $originalName ?: basename($target),
            'mime' => $disk->mimeType($target) ?: 'application/pdf',
            'size' => $disk->size($target),
            'uploaded_by' => $admin->id,
        ]);
    }

    /** Helper for tests/CLI: store an UploadedFile on the private disk and attach it. */
    public function attachUpload(Recommendation $rec, User $admin, UploadedFile $file): RecommendationFile
    {
        $path = $file->store('research/tmp', 'local');

        return $this->attachFile($rec, $admin, $path, $file->getClientOriginalName());
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('Only admins can manage recommendations.');
        }
    }
}

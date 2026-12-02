<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Mail\ComplaintUpdatedMail;
use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/** Admin-side complaint workflow: status changes and notes, with client emails for visible updates. */
class ComplaintService
{
    public function addUpdate(Complaint $complaint, User $admin, string $note, ?ComplaintStatus $status = null, bool $visibleToClient = true, ?string $resolution = null): ComplaintUpdate
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('Only admins can update complaints.');
        }
        if (trim($note) === '') {
            throw new InvalidArgumentException('A note is required.');
        }
        if (in_array($status, [ComplaintStatus::Resolved, ComplaintStatus::Closed], true) && blank($resolution ?? $complaint->resolution)) {
            throw new InvalidArgumentException('Please record the resolution before resolving or closing a complaint.');
        }

        $update = DB::transaction(function () use ($complaint, $admin, $note, $status, $visibleToClient, $resolution) {
            $statusChanged = $status !== null && $status !== $complaint->status;

            if ($statusChanged) {
                $complaint->status = $status;
                if (in_array($status, [ComplaintStatus::Resolved, ComplaintStatus::Closed], true)) {
                    $complaint->resolved_at ??= now();
                } else {
                    $complaint->resolved_at = null; // re-opened
                }
            }
            if (filled($resolution)) {
                $complaint->resolution = trim($resolution);
            }
            $complaint->acknowledged_at ??= now();
            $complaint->assigned_to ??= $admin->id;
            $complaint->save();

            return $complaint->updates()->create([
                'status' => $statusChanged ? $status : null,
                'note' => trim($note),
                'visible_to_client' => $visibleToClient,
                'created_by' => $admin->id,
            ]);
        });

        if ($visibleToClient && $complaint->email) {
            Mail::to($complaint->email)->queue(new ComplaintUpdatedMail($complaint->fresh(), $update));
        }

        return $update;
    }
}

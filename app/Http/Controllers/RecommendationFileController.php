<?php

namespace App\Http\Controllers;

use App\Models\RecommendationFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Secure research-report download (route middleware: auth, verified, subscribed + per-file policy). */
class RecommendationFileController extends Controller
{
    public function __invoke(RecommendationFile $file): StreamedResponse
    {
        Gate::authorize('download', $file);

        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);

        activity('downloads')->performedOn($file->recommendation)
            ->withProperties(['file_id' => $file->id, 'ip' => request()->ip()])
            ->log('Research report downloaded');

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

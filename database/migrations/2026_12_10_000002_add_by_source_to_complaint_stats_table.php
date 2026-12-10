<?php

use App\Models\ComplaintStat;
use App\Services\ComplaintStatsService;
use App\Support\PublicContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-source figures for the SEBI "Number of client's complaints" table:
 * {direct|scores|other: {pending_at_start, received, resolved, pending_at_end, pending_over_3_months, avg_resolution_days}}.
 *
 * Existing auto-generated months are backfilled from the complaints table; only the new
 * column is written, so published totals are unchanged. Manually entered months stay null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaint_stats', function (Blueprint $table) {
            $table->json('by_source')->nullable()->after('received_by_source');
        });

        $service = app(ComplaintStatsService::class);
        ComplaintStat::where('is_manual', false)->each(function (ComplaintStat $stat) use ($service) {
            $stat->forceFill(['by_source' => $service->computeBySource($stat->month)])->saveQuietly();
        });

        PublicContentCache::forgetComplaintStats();
    }

    public function down(): void
    {
        Schema::table('complaint_stats', function (Blueprint $table) {
            $table->dropColumn('by_source');
        });
    }
};

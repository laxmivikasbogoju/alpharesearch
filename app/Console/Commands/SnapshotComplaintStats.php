<?php

namespace App\Console\Commands;

use App\Services\ComplaintStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Writes the previous month's complaint figures to complaint_stats (the public disclosure table).
 * Scheduled on the 1st; SEBI expects the table to be updated by the 7th of each month.
 * Rows an admin edited by hand (is_manual) are kept.
 */
class SnapshotComplaintStats extends Command
{
    protected $signature = 'ra:complaint-stats {--month= : Month to compute, YYYY-MM (default: last month)} {--all : Rebuild every month since the first complaint}';

    protected $description = 'Snapshot monthly complaint statistics for the public disclosure';

    public function handle(ComplaintStatsService $stats): int
    {
        if ($this->option('all')) {
            $written = $stats->regenerate();
        } else {
            try {
                $month = $this->option('month')
                    ? CarbonImmutable::createFromFormat('!Y-m', $this->option('month'))
                    : CarbonImmutable::now()->subMonthNoOverflow();
            } catch (\Throwable) {
                $month = null;
            }

            if (! $month) {
                $this->error('Use --month=YYYY-MM');

                return self::INVALID;
            }

            $written = $stats->regenerate($month, $month);
        }

        $this->info("Wrote {$written} month(s) of complaint statistics.");

        return self::SUCCESS;
    }
}

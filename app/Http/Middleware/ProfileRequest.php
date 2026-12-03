<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dev-only request profiler: counts SQL queries and measures server time per request.
 * Does nothing unless APP_DEBUG=true. Results go to a `Server-Timing` response header
 * (visible in the browser's Network tab) and to the log at debug level.
 */
class ProfileRequest
{
    private static int $queries = 0;

    private static float $dbMs = 0.0;

    /** Id of the event dispatcher the listener is attached to (tests swap the app per test). */
    private static ?int $listeningOn = null;

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.debug')) {
            return $next($request);
        }

        $events = app('events');
        if (self::$listeningOn !== spl_object_id($events)) {
            DB::listen(function (QueryExecuted $query) {
                self::$queries++;
                self::$dbMs += $query->time;
            });
            self::$listeningOn = spl_object_id($events);
        }

        self::$queries = 0;
        self::$dbMs = 0.0;
        $start = microtime(true);

        $response = $next($request);

        $totalMs = (microtime(true) - $start) * 1000;
        $response->headers->set('Server-Timing', sprintf(
            'app;dur=%.1f, db;dur=%.1f;desc="%d queries"', $totalMs, self::$dbMs, self::$queries
        ));

        Log::debug(sprintf('[profile] %s %s %d: %.1f ms, %d queries (%.1f ms db)',
            $request->method(), $request->path(), $response->getStatusCode(), $totalMs, self::$queries, self::$dbMs));

        return $response;
    }

    /** @return array{queries: int, db_ms: float} counters for the request that just finished. */
    public static function last(): array
    {
        return ['queries' => self::$queries, 'db_ms' => self::$dbMs];
    }
}

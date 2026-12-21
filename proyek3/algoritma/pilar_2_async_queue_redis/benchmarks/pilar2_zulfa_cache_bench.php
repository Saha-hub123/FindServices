<?php
/**
 * Benchmark Pilar 2 - Zulfa et al. (2024) Adaptasi Look-Aside Caching (Redis vs Uncached MySQL)
 * Mengukur Cache Hit Ratio (HR%), Reduksi Query SQL, dan Waktu Eksekusi pada:
 * 1) Chat::unreadCountForUser($userId) [TTL 300s + forgetUnreadCountCache invalidation]
 * 2) Otorisasi Channel Private Booking [channels.php Cache::remember TTL 60s vs query DB langsung]
 * 3) Pengukuran Cache Hit/Miss & Operasi Redis nyata.
 */

require __DIR__ . '/../../../../vendor/autoload.php';

$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Booking;
use App\Models\Chat;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

$GLOBALS['__cache_hits'] = 0;
$GLOBALS['__cache_misses'] = 0;
Event::listen(CacheHit::class, function () { $GLOBALS['__cache_hits']++; });
Event::listen(CacheMissed::class, function () { $GLOBALS['__cache_misses']++; });

$manifestPath = __DIR__ . '/../../../../storage/app/realtime_benchmark_manifest.json';
$manifest = json_decode(file_get_contents($manifestPath), true);
$customerId = (int) $manifest['customer']['id'];
$providerId = (int) $manifest['provider']['id'];
$allBookingIds = array_map(fn ($b) => (int) $b['id'], $manifest['bookings']);

mt_srand(42);
function makeZipfWorkload(array $pool, int $totalOps, int $hotFractionPct = 80): array {
    $hotSize = max(1, (int) ceil(count($pool) * 0.2));
    $seq = [];
    for ($i = 0; $i < $totalOps; $i++) {
        $isHot = (mt_rand(1, 100) <= $hotFractionPct);
        $seq[] = $isHot ? $pool[mt_rand(0, $hotSize - 1)] : $pool[mt_rand(0, count($pool) - 1)];
    }
    return $seq;
}

function runBookingAuthDirect(array $bookingIds, int $userId): array {
    DB::flushQueryLog();
    DB::enableQueryLog();
    $t0 = microtime(true);
    foreach ($bookingIds as $bid) {
        $booking = Booking::find($bid);
        $allowed = $booking && ($booking->customer_id === $userId || $booking->provider_id === $userId);
        unset($allowed);
    }
    $elapsedMs = (microtime(true) - $t0) * 1000.0;
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    $sqlMs = array_sum(array_column($queries, 'time'));
    return [
        'mode' => 'baseline_mysql_direct',
        'ops' => count($bookingIds),
        'total_time_ms' => round($elapsedMs, 2),
        'avg_op_ms' => round($elapsedMs / count($bookingIds), 4),
        'sql_queries' => count($queries),
        'sql_time_ms' => round($sqlMs, 2),
        'cache_hits' => 0,
        'cache_misses' => count($bookingIds),
        'hit_ratio_pct' => 0.0,
    ];
}

function runBookingAuthRedisCache(array $bookingIds, int $userId, int $writeInvPct = 0): array {
    foreach (array_unique($bookingIds) as $bid) {
        Cache::forget("bench:booking_auth:{$bid}:{$userId}");
    }
    $GLOBALS['__cache_hits'] = 0;
    $GLOBALS['__cache_misses'] = 0;
    DB::flushQueryLog();
    DB::enableQueryLog();
    $t0 = microtime(true);
    $invEvery = $writeInvPct > 0 ? max(1, (int) round(100 / $writeInvPct)) : 0;

    foreach ($bookingIds as $idx => $bid) {
        if ($invEvery > 0 && (($idx + 1) % $invEvery === 0)) {
            Cache::forget("bench:booking_auth:{$bid}:{$userId}");
        }
        $allowed = Cache::remember("bench:booking_auth:{$bid}:{$userId}", 60, function () use ($bid, $userId) {
            $booking = Booking::select(['id', 'customer_id', 'provider_id'])->find($bid);
            return $booking && ($booking->customer_id === $userId || $booking->provider_id === $userId);
        });
        unset($allowed);
    }
    $elapsedMs = (microtime(true) - $t0) * 1000.0;
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    $sqlMs = array_sum(array_column($queries, 'time'));

    $hits = $GLOBALS['__cache_hits'];
    $misses = $GLOBALS['__cache_misses'];
    $total = max(1, $hits + $misses);

    foreach (array_unique($bookingIds) as $bid) {
        Cache::forget("bench:booking_auth:{$bid}:{$userId}");
    }

    return [
        'mode' => 'optimized_redis_cache',
        'write_invalidation_pct' => $writeInvPct,
        'ops' => count($bookingIds),
        'total_time_ms' => round($elapsedMs, 2),
        'avg_op_ms' => round($elapsedMs / count($bookingIds), 4),
        'sql_queries' => count($queries),
        'sql_time_ms' => round($sqlMs, 2),
        'cache_hits' => $hits,
        'cache_misses' => $misses,
        'hit_ratio_pct' => round(($hits / $total) * 100.0, 2),
    ];
}

function runChatUnreadDirect(int $ops, int $customerId, int $providerId): array {
    DB::flushQueryLog();
    DB::enableQueryLog();
    $t0 = microtime(true);
    for ($i = 0; $i < $ops; $i++) {
        $uid = ($i % 5 === 0) ? $providerId : $customerId;
        $cnt = Chat::where('receiver_id', $uid)->where('is_read', false)->count();
        unset($cnt);
    }
    $elapsedMs = (microtime(true) - $t0) * 1000.0;
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    return [
        'mode' => 'baseline_mysql_direct',
        'ops' => $ops,
        'total_time_ms' => round($elapsedMs, 2),
        'avg_op_ms' => round($elapsedMs / $ops, 4),
        'sql_queries' => count($queries),
        'sql_time_ms' => round(array_sum(array_column($queries, 'time')), 2),
        'cache_hits' => 0,
        'cache_misses' => $ops,
        'hit_ratio_pct' => 0.0,
    ];
}

function runChatUnreadRedis(int $ops, int $customerId, int $providerId, int $writeInvPct = 5): array {
    Chat::forgetUnreadCountCache($customerId);
    Chat::forgetUnreadCountCache($providerId);
    $GLOBALS['__cache_hits'] = 0;
    $GLOBALS['__cache_misses'] = 0;
    DB::flushQueryLog();
    DB::enableQueryLog();
    $t0 = microtime(true);
    $invEvery = $writeInvPct > 0 ? max(1, (int) round(100 / $writeInvPct)) : 0;

    for ($i = 0; $i < $ops; $i++) {
        $uid = ($i % 5 === 0) ? $providerId : $customerId;
        if ($invEvery > 0 && (($i + 1) % $invEvery === 0)) {
            Chat::forgetUnreadCountCache($uid); // invalidasi seperti saat ChatController::store()/markAsRead()
        }
        $cnt = Chat::unreadCountForUser($uid);
        unset($cnt);
    }
    $elapsedMs = (microtime(true) - $t0) * 1000.0;
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    $hits = $GLOBALS['__cache_hits'];
    $misses = $GLOBALS['__cache_misses'];
    $total = max(1, $hits + $misses);

    return [
        'mode' => 'optimized_redis_cache',
        'write_invalidation_pct' => $writeInvPct,
        'ops' => $ops,
        'total_time_ms' => round($elapsedMs, 2),
        'avg_op_ms' => round($elapsedMs / $ops, 4),
        'sql_queries' => count($queries),
        'sql_time_ms' => round(array_sum(array_column($queries, 'time')), 2),
        'cache_hits' => $hits,
        'cache_misses' => $misses,
        'hit_ratio_pct' => round(($hits / $total) * 100.0, 2),
    ];
}

// Jalankan multi-working-set persis gaya evaluasi variasi ukuran working set Zulfa et al. (2024): 10, 25, 50, 100 bookings
$workingSets = [10, 25, 50, 100];
$bookingAuthResults = [];
foreach ($workingSets as $wsSize) {
    $pool = array_slice($allBookingIds, 0, $wsSize);
    $workload = makeZipfWorkload($pool, 1000, 80);
    $base = runBookingAuthDirect($workload, $customerId);
    $optReadOnly = runBookingAuthRedisCache($workload, $customerId, 0);
    $optRw10 = runBookingAuthRedisCache($workload, $customerId, 10);
    $bookingAuthResults[] = [
        'working_set_bookings' => $wsSize,
        'baseline_direct_mysql' => $base,
        'optimized_redis_readonly' => $optReadOnly,
        'optimized_redis_10pct_invalidation' => $optRw10,
        'sql_reduction_readonly_pct' => round(($base['sql_queries'] - $optReadOnly['sql_queries']) / $base['sql_queries'] * 100, 2),
        'speedup_readonly_x' => round($base['total_time_ms'] / max(0.01, $optReadOnly['total_time_ms']), 2),
    ];
    echo sprintf(
        "[Zulfa WS=%3d] Direct: %.1fms (%d SQL) | Redis R/O: %.1fms (%d SQL, HR=%.2f%%) | Redis RW10%%: %.1fms (%d SQL, HR=%.2f%%)\n",
        $wsSize, $base['total_time_ms'], $base['sql_queries'],
        $optReadOnly['total_time_ms'], $optReadOnly['sql_queries'], $optReadOnly['hit_ratio_pct'],
        $optRw10['total_time_ms'], $optRw10['sql_queries'], $optRw10['hit_ratio_pct']
    );
}

$chatBase = runChatUnreadDirect(1000, $customerId, $providerId);
$chatOpt0 = runChatUnreadRedis(1000, $customerId, $providerId, 0);
$chatOpt5 = runChatUnreadRedis(1000, $customerId, $providerId, 5);
$chatOpt10 = runChatUnreadRedis(1000, $customerId, $providerId, 10);

echo sprintf(
    "[Chat::unreadCountForUser N=1000] Direct: %.1fms (%d SQL) | Redis 0%%inv: %.1fms (HR=%.2f%%) | Redis 5%%inv: %.1fms (HR=%.2f%%) | Redis 10%%inv: %.1fms (HR=%.2f%%)\n",
    $chatBase['total_time_ms'], $chatBase['sql_queries'],
    $chatOpt0['total_time_ms'], $chatOpt0['hit_ratio_pct'],
    $chatOpt5['total_time_ms'], $chatOpt5['hit_ratio_pct'],
    $chatOpt10['total_time_ms'], $chatOpt10['hit_ratio_pct']
);

$out = [
    'benchmark' => 'Pilar 2 - Zulfa et al. (2024) Adaptasi Look-Aside Redis Caching',
    'booking_channel_auth_working_sets' => $bookingAuthResults,
    'chat_unread_count' => [
        'baseline_direct_mysql' => $chatBase,
        'optimized_redis_0pct_inv' => $chatOpt0,
        'optimized_redis_5pct_inv' => $chatOpt5,
        'optimized_redis_10pct_inv' => $chatOpt10,
    ],
];

$outPath = __DIR__ . '/pilar2_zulfa_cache_results.json';
file_put_contents($outPath, json_encode($out, JSON_PRETTY_PRINT));
echo "Saved to {$outPath}\n";

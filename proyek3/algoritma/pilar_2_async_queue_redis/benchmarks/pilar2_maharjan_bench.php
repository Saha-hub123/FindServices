<?php
/**
 * Benchmark Pilar 2 - Maharjan et al. (2023) OpenMessaging Workload Adaptation
 * Menguji Laravel Queue: Baseline (QUEUE_CONNECTION=database / MySQL)
 * vs Optimized (QUEUE_CONNECTION=redis / Predis In-Memory).
 *
 * Parameter persis Maharjan et al. (2023):
 * 1) Throughput sweep (6 ukuran pesan): 10 B, 100 B, 1 KB, 10 KB, 50 KB, 100 KB
 * 2) Latency percentile sweep @ 32 KB (5 laju target): 1, 3, 6, 10, 15 MB/s (32, 96, 192, 320, 480 events/s)
 *    Metrik: events/s, MB/s, P50, P75, P95, P99 (ms).
 */

require __DIR__ . '/../../../../vendor/autoload.php';

$options = getopt('', [
    'role::',          // orchestrator | consumer
    'driver::',        // redis | database
    'mode::',          // throughput | latency | all
    'duration::',      // seconds per sub-test (default 30)
    'size::',
    'rate::',
    'queue::',
    'max-jobs::',
    'out::',
]);

$role = $options['role'] ?? 'orchestrator';
$driver = $options['driver'] ?? 'redis';
$mode = $options['mode'] ?? 'all';
$duration = (int) ($options['duration'] ?? 30);
$queueName = $options['queue'] ?? 'bench_maharjan';
$phpBin = PHP_BINARY;

$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

function percentile(array $sorted, float $p): float {
    $n = count($sorted);
    if ($n === 0) return 0.0;
    $idx = ($p / 100.0) * ($n - 1);
    $lo = (int) floor($idx);
    $hi = (int) ceil($idx);
    if ($lo === $hi) return (float) $sorted[$lo];
    return $sorted[$lo] + ($idx - $lo) * ($sorted[$hi] - $sorted[$lo]);
}

function summarizeLatencies(array $latMs): array {
    if (empty($latMs)) {
        return ['count' => 0, 'mean' => 0, 'p50' => 0, 'p75' => 0, 'p95' => 0, 'p99' => 0, 'min' => 0, 'max' => 0];
    }
    sort($latMs);
    $n = count($latMs);
    return [
        'count' => $n,
        'mean' => round(array_sum($latMs) / $n, 3),
        'p50' => round(percentile($latMs, 50), 3),
        'p75' => round(percentile($latMs, 75), 3),
        'p95' => round(percentile($latMs, 95), 3),
        'p99' => round(percentile($latMs, 99), 3),
        'min' => round($latMs[0], 3),
        'max' => round($latMs[$n - 1], 3),
    ];
}

function clearQueueStorage(string $driver, string $queueName): void {
    if ($driver === 'redis') {
        $conn = Redis::connection('default');
        $conn->del(["queues:{$queueName}", "queues:{$queueName}:reserved", "queues:{$queueName}:delayed", "queues:{$queueName}:notify"]);
    } else {
        DB::table('jobs')->where('queue', $queueName)->delete();
    }
}

if ($role === 'consumer') {
    $stopFile = $options['out'];
    $latFile = $stopFile . '.lat.jsonl';
    $fh = fopen($latFile, 'w');
    $qConn = Queue::connection($driver);
    $idleEmpty = 0;

    while (true) {
        $job = $qConn->pop($queueName);
        if ($job !== null) {
            $tPop = microtime(true) * 1000.0;
            $idleEmpty = 0;
            $payload = $job->payload();
            $sentAt = (float) ($payload['data']['sent_at'] ?? $tPop);
            $bytes = (int) ($payload['data']['bytes'] ?? 0);
            $lat = max(0.0, $tPop - $sentAt);
            fwrite($fh, json_encode(['lat' => $lat, 'bytes' => $bytes, 't_pop' => $tPop]) . "\n");
            $job->delete();
        } else {
            if (file_exists($stopFile)) {
                $idleEmpty++;
                if ($idleEmpty > 20) break;
            }
            usleep(200); // 0.2 ms backoff saat queue kosong
        }
    }
    fclose($fh);
    exit(0);
}

// === ORCHESTRATOR ===
function runSingleTrial(string $phpBin, string $scriptPath, string $driver, string $queueName, int $sizeBytes, float $targetEventsPerSec, int $durationSec): array {
    clearQueueStorage($driver, $queueName);
    $tmpDir = sys_get_temp_dir();
    $token = uniqid('maharjan_', true);
    $stopFile = $tmpDir . DIRECTORY_SEPARATOR . $token . '.stop';
    if (file_exists($stopFile)) @unlink($stopFile);
    @unlink($stopFile . '.lat.jsonl');

    // Start 1 consumer process
    $cmd = sprintf(
        '"%s" "%s" --role=consumer --driver=%s --queue=%s --out="%s"',
        $phpBin, $scriptPath, $driver, $queueName, $stopFile
    );
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes);
    usleep(300000); // 300ms warm consumer startup

    $qConn = Queue::connection($driver);
    $blob = $sizeBytes > 0 ? str_repeat('M', $sizeBytes) : '';
    $tStart = microtime(true);
    $tEnd = $tStart + $durationSec;
    $sentCount = 0;

    // Producer loop (1 producer -> exact Maharjan setup)
    $intervalSec = $targetEventsPerSec > 0 ? (1.0 / $targetEventsPerSec) : 0.0;
    $nextDue = $tStart;

    while (microtime(true) < $tEnd) {
        if ($targetEventsPerSec > 0) {
            while (($now = microtime(true)) < $nextDue) {
                $sleepUs = (int) (($nextDue - $now) * 1_000_000);
                // Windows usleep granularitas ~15.6ms: hanya tidur jika sisa >= 20ms, sisanya spin-wait presisi tinggi
                if ($sleepUs >= 20000) {
                    usleep($sleepUs - 16000);
                }
            }
            $nextDue += $intervalSec;
            // Hindari drift burst bila producer tertinggal karena I/O broker penuh
            if (microtime(true) - $nextDue > 0.25) {
                $nextDue = microtime(true);
            }
        }

        $qConn->push('Bench\\NoopJob', [
            'sent_at' => microtime(true) * 1000.0,
            'bytes' => $sizeBytes,
            'blob' => $blob,
        ], $queueName);
        $sentCount++;
    }

    $tProduceEnd = microtime(true);
    // Signal consumer to drain remaining jobs and stop
    file_put_contents($stopFile, 'stop');
    $drainDeadline = microtime(true) + 180.0;
    $status = proc_get_status($proc);
    while ($status['running'] && microtime(true) < $drainDeadline) {
        usleep(50000);
        $status = proc_get_status($proc);
    }
    if ($status['running']) proc_terminate($proc);
    proc_close($proc);
    $tTotalEnd = microtime(true);

    $latencies = [];
    $latFile = $stopFile . '.lat.jsonl';
    if (file_exists($latFile)) {
        $fh = fopen($latFile, 'r');
        while (($line = fgets($fh)) !== false) {
            $row = json_decode($line, true);
            if (is_array($row) && isset($row['lat'])) {
                $latencies[] = (float) $row['lat'];
            }
        }
        fclose($fh);
    }
    @unlink($stopFile);
    @unlink($latFile);
    clearQueueStorage($driver, $queueName);

    $consumedCount = count($latencies);
    $produceElapsed = max(0.001, $tProduceEnd - $tStart);
    $totalElapsed = max(0.001, $tTotalEnd - $tStart);
    $consumedEventsPerSec = $consumedCount / $totalElapsed;
    $producedEventsPerSec = $sentCount / $produceElapsed;
    $mbPerSec = ($consumedEventsPerSec * $sizeBytes) / (1024 * 1024);

    return [
        'driver' => $driver,
        'payload_bytes' => $sizeBytes,
        'target_events_per_sec' => $targetEventsPerSec,
        'duration_sec' => $durationSec,
        'produced_events' => $sentCount,
        'consumed_events' => $consumedCount,
        'produce_rate_events_s' => round($producedEventsPerSec, 2),
        'sustained_events_per_sec' => round($consumedEventsPerSec, 2),
        'throughput_mb_per_sec' => round($mbPerSec, 4),
        'latency' => summarizeLatencies($latencies),
    ];
}

$scriptPath = __FILE__;
$driversToRun = $driver === 'both' ? ['database', 'redis'] : [$driver];
$payloadSizes = [10, 100, 1024, 10240, 51200, 102400]; // 10B, 100B, 1KB, 10KB, 50KB, 100KB
$latencyRates = [
    ['mbps' => 1,  'events_s' => 32],
    ['mbps' => 3,  'events_s' => 96],
    ['mbps' => 6,  'events_s' => 192],
    ['mbps' => 10, 'events_s' => 320],
    ['mbps' => 15, 'events_s' => 480],
];

$allResults = [
    'benchmark' => 'Pilar 2 - Maharjan et al. (2023) Queue Throughput & Latency',
    'duration_per_variant_sec' => $duration,
    'throughput_sweep' => [],
    'latency_sweep_32kb' => [],
];

if ($mode === 'throughput' || $mode === 'all') {
    foreach ($driversToRun as $drv) {
        foreach ($payloadSizes as $sz) {
            echo "[Throughput][{$drv}] size={$sz}B duration={$duration}s...\n";
            $res = runSingleTrial($phpBin, $scriptPath, $drv, $queueName, $sz, 0, $duration);
            $allResults['throughput_sweep'][] = $res;
            echo sprintf(
                "  -> produced=%d consumed=%d rate=%.2f events/s (%.4f MB/s) P50=%.2fms P95=%.2fms\n",
                $res['produced_events'], $res['consumed_events'], $res['sustained_events_per_sec'],
                $res['throughput_mb_per_sec'], $res['latency']['p50'], $res['latency']['p95']
            );
        }
    }
}

if ($mode === 'latency' || $mode === 'all') {
    $filterRate = isset($options['rate']) && $options['rate'] !== '' ? (int) $options['rate'] : null;
    foreach ($driversToRun as $drv) {
        foreach ($latencyRates as $r) {
            if ($filterRate !== null && $r['events_s'] !== $filterRate) {
                continue;
            }
            echo "[Latency 32KB][{$drv}] target={$r['mbps']} MB/s ({$r['events_s']} events/s) duration={$duration}s...\n";
            $res = runSingleTrial($phpBin, $scriptPath, $drv, $queueName, 32768, (float) $r['events_s'], $duration);
            $res['target_mb_per_sec'] = $r['mbps'];
            $allResults['latency_sweep_32kb'][] = $res;
            echo sprintf(
                "  -> target=%.0f/s actual=%.2f/s P50=%.2f P75=%.2f P95=%.2f P99=%.2f ms\n",
                $r['events_s'], $res['sustained_events_per_sec'],
                $res['latency']['p50'], $res['latency']['p75'], $res['latency']['p95'], $res['latency']['p99']
            );
        }
    }
}

$outPath = $options['out'] ?? (__DIR__ . "/pilar2_maharjan_{$driver}_{$duration}s.json");
file_put_contents($outPath, json_encode($allResults, JSON_PRETTY_PRINT));
echo "Saved to {$outPath}\n";

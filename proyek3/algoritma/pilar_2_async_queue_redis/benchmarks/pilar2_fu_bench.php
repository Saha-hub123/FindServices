<?php
/**
 * Benchmark Pilar 2 - Fu, Zhang, & Yu (2021) Message Queuing Systems Comparison
 * Parameter persis Section V jurnal:
 * Factor 1 (Message Size, 1P/1C): 100 B, 1 KB (1024 B), 4 KB (4096 B)
 * Factor 2 (Producers/Consumers Count, 4 KB): 1, 3, 5 (simetris 1P/1C, 3P/3C, 5P/5C)
 * Driver: Baseline (database / MySQL) vs Optimized (redis / Predis)
 * Metrik: Throughput (MB/s & msgs/s) dan Average Latency (ms).
 */

require __DIR__ . '/../../../../vendor/autoload.php';

$options = getopt('', [
    'role::',       // orchestrator | producer | consumer
    'driver::',     // redis | database | both
    'duration::',
    'size::',
    'count::',
    'queue::',
    'prefix::',
    'out::',
]);

$role = $options['role'] ?? 'orchestrator';
$driver = $options['driver'] ?? 'both';
$duration = (int) ($options['duration'] ?? 15);
$queueName = $options['queue'] ?? 'bench_fu';
$phpBin = PHP_BINARY;

$app = require __DIR__ . '/../../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

if ($role === 'producer') {
    $sz = (int) ($options['size'] ?? 4096);
    $stopFile = $options['out'];
    $blob = str_repeat('F', $sz);
    $qConn = Queue::connection($driver);
    $cnt = 0;
    while (!file_exists($stopFile)) {
        $qConn->push('Bench\\FuJob', [
            'sent_at' => microtime(true) * 1000.0,
            'bytes' => $sz,
            'blob' => $blob,
        ], $queueName);
        $cnt++;
    }
    file_put_contents($options['prefix'] . '.prod.txt', (string) $cnt);
    exit(0);
}

if ($role === 'consumer') {
    $stopFile = $options['out'];
    $latFile = $options['prefix'] . '.lat.jsonl';
    $fh = fopen($latFile, 'w');
    $qConn = Queue::connection($driver);
    $idle = 0;
    while (true) {
        $job = $qConn->pop($queueName);
        if ($job !== null) {
            $tPop = microtime(true) * 1000.0;
            $idle = 0;
            $payload = $job->payload();
            $sentAt = (float) ($payload['data']['sent_at'] ?? $tPop);
            fwrite($fh, number_format(max(0.0, $tPop - $sentAt), 3, '.', '') . "\n");
            $job->delete();
        } else {
            if (file_exists($stopFile)) {
                $idle++;
                if ($idle > 15) break;
            }
            usleep(200);
        }
    }
    fclose($fh);
    exit(0);
}

function clearFuQueue(string $driver, string $queueName): void {
    if ($driver === 'redis') {
        $conn = Redis::connection('default');
        $conn->del(["queues:{$queueName}", "queues:{$queueName}:reserved", "queues:{$queueName}:delayed", "queues:{$queueName}:notify"]);
    } else {
        DB::table('jobs')->where('queue', $queueName)->delete();
    }
}

function runFuScenario(string $phpBin, string $scriptPath, string $driver, string $queueName, int $sizeBytes, int $pcCount, int $durationSec): array {
    clearFuQueue($driver, $queueName);
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('fu_', true);
    $stopFile = $tmp . '.stop';
    $prodStop = $tmp . '.prodstop';

    $consumers = [];
    for ($i = 0; $i < $pcCount; $i++) {
        $pfx = "{$tmp}_c{$i}";
        $cmd = sprintf('"%s" "%s" --role=consumer --driver=%s --queue=%s --prefix="%s" --out="%s"', $phpBin, $scriptPath, $driver, $queueName, $pfx, $stopFile);
        $consumers[] = ['proc' => proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $p), 'pfx' => $pfx];
    }
    usleep(300000);

    $producers = [];
    $tStart = microtime(true);
    for ($i = 0; $i < $pcCount; $i++) {
        $pfx = "{$tmp}_p{$i}";
        $cmd = sprintf('"%s" "%s" --role=producer --driver=%s --queue=%s --size=%d --prefix="%s" --out="%s"', $phpBin, $scriptPath, $driver, $queueName, $sizeBytes, $pfx, $prodStop);
        $producers[] = ['proc' => proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $p), 'pfx' => $pfx];
    }

    sleep($durationSec);
    file_put_contents($prodStop, 'stop');
    foreach ($producers as $pr) proc_close($pr['proc']);

    file_put_contents($stopFile, 'stop');
    $deadline = microtime(true) + 30.0;
    foreach ($consumers as $cn) {
        $st = proc_get_status($cn['proc']);
        while ($st['running'] && microtime(true) < $deadline) {
            usleep(50000);
            $st = proc_get_status($cn['proc']);
        }
        if ($st['running']) proc_terminate($cn['proc']);
        proc_close($cn['proc']);
    }
    $tEnd = microtime(true);

    $producedTotal = 0;
    foreach ($producers as $pr) {
        $f = $pr['pfx'] . '.prod.txt';
        if (file_exists($f)) {
            $producedTotal += (int) trim(file_get_contents($f));
            @unlink($f);
        }
    }

    $latencies = [];
    foreach ($consumers as $cn) {
        $f = $cn['pfx'] . '.lat.jsonl';
        if (file_exists($f)) {
            foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $latencies[] = (float) $line;
            }
            @unlink($f);
        }
    }
    @unlink($stopFile);
    @unlink($prodStop);
    clearFuQueue($driver, $queueName);

    $elapsed = max(0.001, $tEnd - $tStart);
    $consumed = count($latencies);
    $msgsPerSec = $consumed / $elapsed;
    $mbPerSec = ($msgsPerSec * $sizeBytes) / (1024 * 1024);
    sort($latencies);
    $avgLat = $consumed > 0 ? array_sum($latencies) / $consumed : 0.0;
    $p95 = $consumed > 0 ? $latencies[(int) floor(0.95 * ($consumed - 1))] : 0.0;

    return [
        'driver' => $driver,
        'payload_bytes' => $sizeBytes,
        'producers_consumers' => $pcCount,
        'duration_sec' => $durationSec,
        'produced_msgs' => $producedTotal,
        'consumed_msgs' => $consumed,
        'throughput_msgs_per_sec' => round($msgsPerSec, 2),
        'throughput_mb_per_sec' => round($mbPerSec, 4),
        'avg_latency_ms' => round($avgLat, 3),
        'p95_latency_ms' => round($p95, 3),
    ];
}

$scriptPath = __FILE__;
$drivers = $driver === 'both' ? ['database', 'redis'] : [$driver];
$results = [
    'benchmark' => 'Pilar 2 - Fu et al. (2021) Message Size & Producer/Consumer Scaling',
    'duration_per_scenario_sec' => $duration,
    'factor_1_message_size_1pc' => [],
    'factor_2_pc_scaling_4kb' => [],
];

foreach ($drivers as $drv) {
    foreach ([100, 1024, 4096] as $sz) {
        echo "[Fu Factor 1: Size][{$drv}] size={$sz}B, 1P/1C, {$duration}s...\n";
        $r = runFuScenario($phpBin, $scriptPath, $drv, $queueName, $sz, 1, $duration);
        $results['factor_1_message_size_1pc'][] = $r;
        echo "  -> {$r['throughput_msgs_per_sec']} msgs/s ({$r['throughput_mb_per_sec']} MB/s), avgLat={$r['avg_latency_ms']} ms\n";
    }
    foreach ([1, 3, 5] as $pc) {
        echo "[Fu Factor 2: P/C][{$drv}] 4KB, {$pc}P/{$pc}C, {$duration}s...\n";
        $r = runFuScenario($phpBin, $scriptPath, $drv, $queueName, 4096, $pc, $duration);
        $results['factor_2_pc_scaling_4kb'][] = $r;
        echo "  -> {$r['throughput_msgs_per_sec']} msgs/s ({$r['throughput_mb_per_sec']} MB/s), avgLat={$r['avg_latency_ms']} ms\n";
    }
}

$outPath = $options['out'] ?? (__DIR__ . "/pilar2_fu_{$driver}_{$duration}s.json");
file_put_contents($outPath, json_encode($results, JSON_PRETTY_PRINT));
echo "Saved to {$outPath}\n";

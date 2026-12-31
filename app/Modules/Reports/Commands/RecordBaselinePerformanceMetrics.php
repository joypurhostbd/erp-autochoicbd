<?php

namespace App\Modules\Reports\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RecordBaselinePerformanceMetrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'metrics:baseline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Measure and output baseline system performance metrics (DB, Cache, Memory)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== MaccPro ERP Baseline Performance Metrics ===');

        // 1. Database Latency
        $dbStart = microtime(true);
        try {
            DB::connection()->getPdo();
            $dbDuration = round((microtime(true) - $dbStart) * 1000, 2);
            $this->line("Database Latency: {$dbDuration} ms [OK]");
        } catch (\Throwable $e) {
            $this->error("Database Connection Failed: {$e->getMessage()}");

            return Command::FAILURE;
        }

        // 2. Cache Latency
        $cacheStart = microtime(true);
        try {
            $key = '__perf_metric_'.uniqid();
            Cache::put($key, '1', 5);
            Cache::get($key);
            Cache::forget($key);
            $cacheDuration = round((microtime(true) - $cacheStart) * 1000, 2);
            $this->line("Cache Latency: {$cacheDuration} ms [OK]");
        } catch (\Throwable $e) {
            $this->error("Cache Operation Failed: {$e->getMessage()}");

            return Command::FAILURE;
        }

        // 3. Memory Usage
        $memUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
        $memPeak = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
        $this->line("Memory Usage: {$memUsage} MB (Peak: {$memPeak} MB)");

        // 4. PHP Version & Extensions
        $this->line('PHP Version: '.PHP_VERSION);
        $this->line('Database Driver: '.DB::connection()->getDriverName());

        $this->info('Baseline metrics verified successfully.');

        return Command::SUCCESS;
    }
}

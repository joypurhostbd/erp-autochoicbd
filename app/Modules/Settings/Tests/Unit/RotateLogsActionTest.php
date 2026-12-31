<?php

declare(strict_types=1);

namespace App\Modules\Settings\Tests\Unit;

use App\Modules\Settings\Actions\RotateLogsAction;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RotateLogsActionTest extends TestCase
{
    protected string $tempLogDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempLogDir = storage_path('logs_test_'.uniqid());
        if (! File::exists($this->tempLogDir)) {
            File::makeDirectory($this->tempLogDir, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        if (File::exists($this->tempLogDir)) {
            File::deleteDirectory($this->tempLogDir);
        }

        parent::tearDown();
    }

    public function test_prunes_files_older_than_retention_days(): void
    {
        // 1. Create an old log file (40 days old)
        $oldFile = $this->tempLogDir.DIRECTORY_SEPARATOR.'laravel-2026-07-15.log';
        File::put($oldFile, 'old log content');
        touch($oldFile, time() - (40 * 86400));

        // 2. Create a recent log file (5 days old)
        $recentFile = $this->tempLogDir.DIRECTORY_SEPARATOR.'laravel-2026-08-19.log';
        File::put($recentFile, 'recent log content');
        touch($recentFile, time() - (5 * 86400));

        $action = new RotateLogsAction;
        $report = $action->execute(days: 30, maxSizeBytes: 10 * 1024 * 1024, dryRun: false, customLogsPath: $this->tempLogDir);

        $this->assertCount(1, $report['pruned_files']);
        $this->assertFileDoesNotExist($oldFile);
        $this->assertFileExists($recentFile);
    }

    public function test_dry_run_does_not_delete_files(): void
    {
        $oldFile = $this->tempLogDir.DIRECTORY_SEPARATOR.'old-cron.log';
        File::put($oldFile, 'old cron log');
        touch($oldFile, time() - (45 * 86400));

        $action = new RotateLogsAction;
        $report = $action->execute(days: 30, maxSizeBytes: 10 * 1024 * 1024, dryRun: true, customLogsPath: $this->tempLogDir);

        $this->assertTrue($report['dry_run']);
        $this->assertCount(1, $report['pruned_files']);
        $this->assertFileExists($oldFile); // File must still exist in dry-run
    }

    public function test_rotates_active_oversized_log_files(): void
    {
        $activeFile = $this->tempLogDir.DIRECTORY_SEPARATOR.'cron.log';
        // Create 2 KB content
        $content = str_repeat('A', 2048);
        File::put($activeFile, $content);

        $action = new RotateLogsAction;
        // Set max size to 1 KB to trigger size rotation
        $report = $action->execute(days: 30, maxSizeBytes: 1024, dryRun: false, customLogsPath: $this->tempLogDir);

        $this->assertCount(1, $report['rotated_files']);
        $this->assertFileExists($activeFile);
        $this->assertEquals(0, filesize($activeFile)); // Active log reset to empty

        $rotatedTarget = $report['rotated_files'][0]['target'];
        $this->assertFileExists($rotatedTarget);
        $this->assertEquals(2048, filesize($rotatedTarget));
    }

    public function test_console_command_executes_successfully(): void
    {
        $this->artisan('logs:rotate', [
            '--days' => 30,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Simulating log rotation without modifying files')
            ->assertExitCode(0);
    }
}

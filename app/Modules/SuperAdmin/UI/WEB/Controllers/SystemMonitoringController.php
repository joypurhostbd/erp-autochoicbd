<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\SystemMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemMonitoringController extends Controller
{
    public function __construct(
        protected SystemMonitoringService $monitoringService
    ) {}

    /**
     * Display the System Monitoring dashboard page.
     */
    public function index(): View
    {
        $metrics = $this->monitoringService->getSystemMetrics();

        return view('super-admin.system-monitoring', compact('metrics'));
    }

    /**
     * Return real-time monitoring JSON snapshot for live dynamic polling.
     */
    public function snapshot(): JsonResponse
    {
        $metrics = $this->monitoringService->getSystemMetrics();

        return response()->json($metrics);
    }

    /**
     * Real-time ping test for a single tenant database (including remote DBs).
     */
    public function pingTenantDb(Request $request): JsonResponse
    {
        $tenantId = (string) $request->input('tenant_id');
        if (empty($tenantId)) {
            return response()->json(['success' => false, 'message' => 'Tenant ID is required.'], 422);
        }

        $result = $this->monitoringService->pingTenantDatabase($tenantId);

        return response()->json($result);
    }

    /**
     * Clear all application and framework caches.
     */
    public function clearCache(Request $request): RedirectResponse
    {
        $success = $this->monitoringService->clearApplicationCache();

        if ($success) {
            return redirect()
                ->route('super-admin.system-monitoring.index')
                ->with('success', 'Application & framework caches cleared successfully.');
        }

        return redirect()
            ->route('super-admin.system-monitoring.index')
            ->with('error', 'Failed to clear system cache.');
    }

    /**
     * Get complete queue data (both pending and failed jobs) as JSON.
     */
    public function queueData(): JsonResponse
    {
        $pending = $this->monitoringService->getPendingJobsList();
        $failed = $this->monitoringService->getFailedJobsList();
        $metrics = $this->monitoringService->getQueueMetrics();

        return response()->json([
            'success' => true,
            'metrics' => $metrics,
            'pending_jobs' => $pending,
            'pending_count' => count($pending),
            'failed_jobs' => $failed,
            'failed_count' => count($failed),
        ]);
    }

    /**
     * Process pending jobs batch via queue:work.
     */
    public function processPendingJobs(Request $request): JsonResponse
    {
        $queue = $request->input('queue');
        $result = $this->monitoringService->processPendingQueue($queue ? (string) $queue : null);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Purge all pending jobs from queues.
     */
    public function purgePendingJobs(Request $request): JsonResponse
    {
        $queue = $request->input('queue');
        $result = $this->monitoringService->purgePendingQueue($queue ? (string) $queue : null);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Get the list of failed queue jobs as JSON.
     */
    public function failedJobs(): JsonResponse
    {
        $jobs = $this->monitoringService->getFailedJobsList();
        $metrics = $this->monitoringService->getQueueMetrics();

        return response()->json([
            'success' => true,
            'metrics' => $metrics,
            'jobs' => $jobs,
            'count' => count($jobs),
        ]);
    }

    /**
     * Retry a specific failed queue job.
     */
    public function retryFailedJob(Request $request, string|int $id): JsonResponse
    {
        $result = $this->monitoringService->retryFailedJob($id);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Delete a specific failed queue job.
     */
    public function deleteFailedJob(Request $request, string|int $id): JsonResponse
    {
        $result = $this->monitoringService->deleteFailedJob($id);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Flush all failed queue jobs.
     */
    public function flushFailedJobs(Request $request): JsonResponse
    {
        $result = $this->monitoringService->flushAllFailedJobs();

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}

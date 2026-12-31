<?php

declare(strict_types=1);

namespace App\Ship\Deployment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Deployment\Jobs\ExecuteGitDeploymentJob;
use App\Ship\Deployment\Models\DeploymentRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class GitDeployWebhookController extends Controller
{
    /**
     * Handle fail-closed HMAC-SHA256 verified GitHub push webhooks.
     */
    public function handle(Request $request, GitManagerService $gitManager): JsonResponse
    {
        if (! (bool) config('git_deploy.enabled', false) || ! (bool) config('git_deploy.webhook_enabled', false)) {
            return response()->json([
                'success' => false,
                'message' => 'Git webhook auto-deployment is disabled.',
            ], 403);
        }

        $secret = trim((string) config('git_deploy.webhook_secret', ''));
        if ($secret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Webhook secret is not configured.',
            ], 403);
        }

        $signatureHeader = (string) $request->header('X-Hub-Signature-256', '');
        $expectedSignature = 'sha256='.hash_hmac('sha256', (string) $request->getContent(), $secret);

        if ($signatureHeader === '' || ! hash_equals($expectedSignature, $signatureHeader)) {
            Log::warning('Rejected Git deploy webhook due to invalid HMAC signature.', [
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 403);
        }

        // Delivery replay guard (when GitHub sends X-GitHub-Delivery header)
        $deliveryId = trim((string) $request->header('X-GitHub-Delivery', ''));
        if ($deliveryId !== '' && ! Cache::add('git_deploy:delivery:'.$deliveryId, true, 3600)) {
            return response()->json([
                'success' => true,
                'ignored' => true,
                'message' => 'Duplicate webhook delivery ignored.',
            ]);
        }

        $event = strtolower((string) $request->header('X-GitHub-Event', ''));
        if ($event === 'ping') {
            return response()->json([
                'success' => true,
                'message' => 'pong',
            ]);
        }

        if ($event !== 'push') {
            return response()->json([
                'success' => true,
                'ignored' => true,
                'message' => 'Ignored non-push event.',
            ]);
        }

        $payload = $request->json()->all();
        $ref = (string) ($payload['ref'] ?? '');
        $targetBranch = trim((string) config('git_deploy.webhook_branch', 'main'));
        $expectedRef = 'refs/heads/'.$targetBranch;

        if ($ref !== $expectedRef) {
            return response()->json([
                'success' => true,
                'ignored' => true,
                'message' => "Ignored push to non-target branch ({$ref}).",
            ]);
        }

        $remote = trim((string) config('git_deploy.webhook_remote', 'origin')) ?: 'origin';
        $profile = $gitManager->getHostingProfile();
        $options = $gitManager->getProfileDefaults($profile);
        $pusherName = trim((string) ($payload['pusher']['name'] ?? 'github-webhook')) ?: 'github-webhook';

        $runId = 0;
        if (Schema::hasTable('deployment_runs')) {
            // Avoid orphaned pending rows when a deployment is already queued/running for this branch.
            $existingActive = DeploymentRun::query()
                ->where('remote', $remote)
                ->where('branch', $targetBranch)
                ->whereIn('status', [DeploymentRun::STATUS_PENDING, DeploymentRun::STATUS_RUNNING])
                ->latest('id')
                ->first();

            if ($existingActive !== null) {
                return response()->json([
                    'success' => true,
                    'ignored' => true,
                    'message' => "A deployment for {$remote}/{$targetBranch} is already queued or running.",
                    'deployment_run_id' => $existingActive->id,
                    'status' => $existingActive->status,
                ], 202);
            }

            $run = DeploymentRun::query()->create([
                'trigger' => DeploymentRun::TRIGGER_WEBHOOK,
                'triggered_by_name' => $pusherName,
                'remote' => $remote,
                'branch' => $targetBranch,
                'from_commit' => $gitManager->getLatestCommit()['hash'] ?? null,
                'status' => DeploymentRun::STATUS_PENDING,
                'hosting_profile' => $profile,
                'pipeline_options' => $options,
            ]);
            $runId = (int) $run->id;
        }

        ExecuteGitDeploymentJob::dispatch($runId, $remote, $targetBranch, $options);

        return response()->json([
            'success' => true,
            'message' => "Deployment queued for {$remote}/{$targetBranch}.",
            'deployment_run_id' => $runId ?: null,
            'branch' => $targetBranch,
            'status' => DeploymentRun::STATUS_PENDING,
        ], 202);
    }
}

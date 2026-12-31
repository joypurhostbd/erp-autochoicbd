<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\WEB\Controllers;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Jobs\ProcessWebhookJob;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Services\WebhookSignatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Public inbound WooCommerce webhook endpoint.
 *
 * No CSRF and no authentication — authenticity is established by verifying the
 * X-WC-Webhook-Signature header (HMAC-SHA256 over the raw request body). The
 * event is persisted and queued; actual processing happens in ProcessWebhookJob.
 */
class WooCommerceWebhookController extends Controller
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
        protected WebhookSignatureService $signatureService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        // Fail closed when the tenant has no active WooCommerce configuration.
        $config = $this->repository->findWooCommerceSyncConfig();
        if (! $config || ! $config->is_active || ! $config->webhook_secret) {
            return response()->json([
                'success' => false,
                'message' => 'WooCommerce webhook endpoint is not configured for this tenant.',
            ], 401);
        }

        // WooCommerce signs the raw request body, so verify getContent() — never a decoded array.
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('X-WC-Webhook-Signature', '');

        if (! $this->signatureService->verify($rawPayload, $signature, (string) $config->webhook_secret)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        $topic = (string) $request->header('X-WC-Webhook-Topic', '');
        $deliveryId = (string) ($request->header('X-WC-Webhook-Delivery-Id')
            ?: $request->header('X-WC-Webhook-Id')
            ?: '');

        if ($topic === '' || $deliveryId === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing webhook metadata (X-WC-Webhook-Topic / X-WC-Webhook-Delivery-Id).',
            ], 400);
        }

        try {
            $payload = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        if (! is_array($payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook payload.',
            ], 400);
        }

        // Persist (dedupes on tenant_id + delivery id) and queue async processing.
        $event = $this->repository->createWooCommerceWebhookEvent([
            'tenant_id' => tenant('id'),
            'event_id' => $deliveryId,
            'event_type' => $topic,
            'resource_id' => isset($payload['id']) ? (string) $payload['id'] : null,
            'status' => 'received',
            'attempts' => 0,
            'payload' => $payload,
        ]);

        $isNew = (bool) $event->wasRecentlyCreated;

        if ($isNew || $event->status !== 'processed') {
            ProcessWebhookJob::dispatch(
                tenantId: (string) tenant('id'),
                eventId: $event->id,
            )->onQueue('integrations');
        }

        return response()->json([
            'success' => true,
            'message' => $isNew ? 'Webhook accepted.' : 'Webhook already received.',
        ], $isNew ? 202 : 200);
    }
}

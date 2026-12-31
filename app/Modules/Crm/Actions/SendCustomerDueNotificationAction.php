<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Customer;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class SendCustomerDueNotificationAction extends Action
{
    public function __construct(
        protected CustomerNotificationService $notificationService,
    ) {}

    public function run(Customer $customer, array $data): array
    {
        $channels = ! empty($data['channels']) ? (array) $data['channels'] : ['sms', 'email', 'whatsapp'];
        $customMessage = $data['custom_message'] ?? null;

        return $this->notificationService->sendDueReminderNotification($customer, $channels, $customMessage);
    }

    public function rules(): array
    {
        return [
            'channels' => ['nullable', 'array'],
            'channels.*' => ['string', 'in:sms,email,whatsapp'],
            'custom_message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        $msg = 'Due notification processed: '.implode(' | ', $result['messages'] ?? ['Completed']);

        return back()->with('success', $msg);
    }

    public function jsonResponse($result = null, $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Due notification processed: '.implode(' | ', $result['messages'] ?? ['Completed']),
            'data' => $result,
        ], $status);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateApiKeyDto;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class GenerateApiKeyAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $integrationsRepository,
    ) {}

    public function run(CreateApiKeyDto $dto): array
    {
        return $this->transaction(function () use ($dto) {
            return $this->integrationsRepository->generateApiKey($dto->name);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function htmlResponse($result = null): RedirectResponse
    {
        return redirect()
            ->route('settings.webhooks-api-keys')
            ->with('success', 'API key created. Copy it now — it won\'t be shown again.')
            ->with('new_api_key', $result['plainKey'] ?? '')
            ->with('new_api_key_name', $result['name'] ?? '');
    }

    public function jsonResponse($result = null, $status = 201): JsonResponse
    {
        return response()->json([
            'message' => 'API key created successfully.',
            'api_key' => $result['plainKey'] ?? null,
            'data' => $result['apiKey'] ?? null,
        ], $status);
    }
}

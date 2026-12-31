<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\API\Controllers;

use App\Modules\Identity\Models\ApiKey;
use App\Modules\Integrations\Actions\GenerateApiKeyAction;
use App\Modules\Integrations\Actions\RevokeApiKeyAction;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateApiKeyDto;
use App\Modules\Integrations\Requests\CreateApiKeyRequest;
use App\Modules\Integrations\Requests\RevokeApiKeyRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ApiKeyController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', ApiKey::class);

        $apiKeys = $this->repository->listApiKeys();

        return response()->json([
            'success' => true,
            'data' => $apiKeys,
        ]);
    }

    public function store(CreateApiKeyRequest $request, GenerateApiKeyAction $action): JsonResponse
    {
        $dto = new CreateApiKeyDto(
            name: $request->input('name'),
        );

        $result = $action->run($dto);

        return $action->jsonResponse($result, 201);
    }

    public function destroy(RevokeApiKeyRequest $request, ApiKey $apiKey, RevokeApiKeyAction $action): JsonResponse
    {
        $this->authorize('delete', $apiKey);

        $result = $action->run($apiKey);

        return $action->jsonResponse($result, 200);
    }
}

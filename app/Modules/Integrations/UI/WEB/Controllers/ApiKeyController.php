<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\WEB\Controllers;

use App\Modules\Identity\Models\ApiKey;
use App\Modules\Integrations\Actions\GenerateApiKeyAction;
use App\Modules\Integrations\Actions\RevokeApiKeyAction;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\CreateApiKeyDto;
use App\Modules\Integrations\Requests\CreateApiKeyRequest;
use App\Modules\Integrations\Requests\RevokeApiKeyRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

class ApiKeyController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function store(CreateApiKeyRequest $request, GenerateApiKeyAction $action): RedirectResponse
    {
        $dto = new CreateApiKeyDto(
            name: $request->input('name'),
        );

        $result = $action->run($dto);

        return $action->htmlResponse($result);
    }

    public function destroy(RevokeApiKeyRequest $request, ApiKey $apiKey, RevokeApiKeyAction $action): RedirectResponse
    {
        $this->authorize('delete', $apiKey);

        $result = $action->run($apiKey);

        return $action->htmlResponse($result);
    }
}

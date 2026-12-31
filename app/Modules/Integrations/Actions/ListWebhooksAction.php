<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListWebhooksAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(): Collection
    {
        return $this->repository->listWebhooks();
    }

    public function htmlResponse($webhooks = null)
    {
        return view('integrations::webhooks.index', compact('webhooks'));
    }

    public function jsonResponse($webhooks = null, $status = 200)
    {
        return response()->json(['data' => $webhooks]);
    }
}

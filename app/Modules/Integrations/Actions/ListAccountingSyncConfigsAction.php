<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListAccountingSyncConfigsAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(): Collection
    {
        return $this->repository->listAccountingSyncConfigs();
    }

    public function htmlResponse($configs = null)
    {
        return view('integrations::accounting.index', compact('configs'));
    }

    public function jsonResponse($configs = null, $status = 200)
    {
        return response()->json(['data' => $configs]);
    }
}

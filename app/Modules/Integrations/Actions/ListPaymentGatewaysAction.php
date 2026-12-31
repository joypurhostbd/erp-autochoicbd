<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListPaymentGatewaysAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(): Collection
    {
        return $this->repository->listPaymentGateways();
    }

    public function htmlResponse($gateways = null)
    {
        return view('integrations::gateways.index', compact('gateways'));
    }

    public function jsonResponse($gateways = null, $status = 200)
    {
        return response()->json(['data' => $gateways]);
    }
}

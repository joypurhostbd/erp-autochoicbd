<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Contracts\ManagerPinOverrideRepositoryInterface;
use App\Modules\Settings\Dtos\ManagerPinOverrideDto;
use App\Ship\Abstracts\Actions\Action;

class LogManagerPinOverrideAction extends Action
{
    public function __construct(
        protected ManagerPinOverrideRepositoryInterface $overrideRepository
    ) {}

    public function run(ManagerPinOverrideDto $dto): ManagerPinOverride
    {
        return $this->overrideRepository->create($dto);
    }
}

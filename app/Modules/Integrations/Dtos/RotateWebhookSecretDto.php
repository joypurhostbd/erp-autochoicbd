<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class RotateWebhookSecretDto extends Dto
{
    public function __construct(
        public readonly int|string $webhookId,
    ) {}
}

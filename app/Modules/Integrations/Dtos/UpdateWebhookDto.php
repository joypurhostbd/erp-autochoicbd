<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateWebhookDto extends Dto
{
    public function __construct(
        public readonly ?string $name,
        public readonly string $url,
        public readonly array $events,
        public readonly bool $is_active = true,
    ) {}
}

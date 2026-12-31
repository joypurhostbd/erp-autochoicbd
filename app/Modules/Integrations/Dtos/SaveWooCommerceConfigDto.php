<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class SaveWooCommerceConfigDto extends Dto
{
    public function __construct(
        public readonly string $store_url,
        public readonly string $consumer_key,
        public readonly string $consumer_secret,
        public readonly ?string $sync_mode = 'manual',
        public readonly ?bool $is_active = true,
        public readonly ?string $webhook_secret = null,
    ) {}
}

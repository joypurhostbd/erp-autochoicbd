<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class SavePaymentGatewayDto extends Dto
{
    public function __construct(
        public readonly string $gateway_name,
        public readonly ?string $display_name = null,
        public readonly ?string $environment = 'sandbox',
        public readonly ?string $merchant_id = null,
        public readonly ?string $merchant_key = null,
        public readonly ?string $merchant_secret = null,
        public readonly ?string $store_id = null,
        public readonly ?bool $is_active = true,
        public readonly ?float $commission_rate = 0.0,
    ) {}
}

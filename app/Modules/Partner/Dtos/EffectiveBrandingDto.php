<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class EffectiveBrandingDto extends Dto
{
    public function __construct(
        public string $source,
        public ?int $partner_id,
        public string $brand_name,
        public ?string $tagline = null,
        public ?string $logo_url = null,
        public ?string $favicon_url = null,
        public string $primary_color = '#ec4899',
        public string $secondary_color = '#8b5cf6',
        public ?string $support_email = null,
        public ?string $support_phone = null,
        public ?string $copyright_text = null,
        public ?string $custom_css = null,
        public string $css_variables = '',
        public bool $is_white_labeled = false,
    ) {}
}

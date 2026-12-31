<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdatePartnerBrandingDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public ?string $brand_name = null,
        public ?string $tagline = null,
        public ?string $logo_path = null,
        public ?string $favicon_path = null,
        public ?string $primary_color = null,
        public ?string $secondary_color = null,
        public ?string $support_email = null,
        public ?string $support_phone = null,
        public ?string $copyright_text = null,
        public ?string $custom_css = null,
        public ?string $login_banner_path = null,
        public ?string $email_header_logo_path = null,
    ) {}

    public static function fromValidated(array $data, int $partnerId): static
    {
        return new static(
            partner_id: $partnerId,
            brand_name: isset($data['brand_name']) ? (string) $data['brand_name'] : null,
            tagline: isset($data['tagline']) ? (string) $data['tagline'] : null,
            logo_path: isset($data['logo_path']) ? (string) $data['logo_path'] : null,
            favicon_path: isset($data['favicon_path']) ? (string) $data['favicon_path'] : null,
            primary_color: isset($data['primary_color']) ? (string) $data['primary_color'] : null,
            secondary_color: isset($data['secondary_color']) ? (string) $data['secondary_color'] : null,
            support_email: isset($data['support_email']) ? (string) $data['support_email'] : null,
            support_phone: isset($data['support_phone']) ? (string) $data['support_phone'] : null,
            copyright_text: isset($data['copyright_text']) ? (string) $data['copyright_text'] : null,
            custom_css: isset($data['custom_css']) ? (string) $data['custom_css'] : null,
            login_banner_path: isset($data['login_banner_path']) ? (string) $data['login_banner_path'] : null,
            email_header_logo_path: isset($data['email_header_logo_path']) ? (string) $data['email_header_logo_path'] : null,
        );
    }
}

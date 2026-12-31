<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\UpdatePartnerBrandingDto;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBranding;
use App\Ship\Abstracts\Actions\Action;

/**
 * Updates or creates white-label branding configurations for a Partner.
 */
class UpdatePartnerBrandingAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'brand_name' => 'nullable|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'logo_path' => 'nullable|string|max:500',
            'favicon_path' => 'nullable|string|max:500',
            'primary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{3}){1,2}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{3}){1,2}$/'],
            'support_email' => 'nullable|email|max:255',
            'support_phone' => 'nullable|string|max:50',
            'copyright_text' => 'nullable|string|max:255',
            'custom_css' => 'nullable|string',
        ];
    }

    public function run(UpdatePartnerBrandingDto $dto): PartnerBranding
    {
        return $this->transaction(function () use ($dto) {
            Partner::findOrFail($dto->partner_id);

            $attributes = array_filter([
                'brand_name' => $dto->brand_name,
                'tagline' => $dto->tagline,
                'logo_path' => $dto->logo_path,
                'favicon_path' => $dto->favicon_path,
                'primary_color' => $dto->primary_color,
                'secondary_color' => $dto->secondary_color,
                'support_email' => $dto->support_email,
                'support_phone' => $dto->support_phone,
                'copyright_text' => $dto->copyright_text,
                'custom_css' => $dto->custom_css,
                'login_banner_path' => $dto->login_banner_path,
                'email_header_logo_path' => $dto->email_header_logo_path,
            ], fn ($value) => $value !== null);

            /** @var PartnerBranding $branding */
            $branding = PartnerBranding::updateOrCreate(
                ['partner_id' => $dto->partner_id],
                $attributes
            );

            return $branding;
        });
    }
}

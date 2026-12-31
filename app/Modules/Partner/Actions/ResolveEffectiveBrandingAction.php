<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\EffectiveBrandingDto;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBranding;
use App\Modules\Partner\Models\PartnerDomain;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use App\Support\TenantDomain;
use Illuminate\Support\Facades\Storage;

/**
 * Three-tier hierarchical branding resolver.
 *
 * Resolves effective branding by cascading:
 * Layer 3 (Customer Tenant) -> Layer 2 (Reseller Partner) -> Layer 1 (Platform Fallback).
 */
class ResolveEffectiveBrandingAction extends Action
{
    public function run(
        Partner|int|null $partnerId = null,
        ?Tenant $tenant = null,
        ?string $host = null
    ): EffectiveBrandingDto {
        $partnerId = $partnerId instanceof Partner ? $partnerId->id : $partnerId;

        // 1. If tenant is provided and belongs to a partner, extract partner_id
        if ($tenant !== null && ! empty($tenant->partner_id)) {
            $partnerId = (int) $tenant->partner_id;
        }

        // 2. If host is provided and partnerId is still unknown, lookup active partner domain
        if ($partnerId === null && ! empty($host)) {
            $normalizedHost = TenantDomain::normalizeHost($host);
            $domainRecord = PartnerDomain::active()->where('domain', $normalizedHost)->first();

            if ($domainRecord !== null) {
                $partnerId = (int) $domainRecord->partner_id;
            }
        }

        // 3. If partnerId is resolved, attempt to load Partner White-Label Branding
        if ($partnerId !== null) {
            $partner = Partner::find($partnerId);

            if ($partner !== null) {
                /** @var PartnerBranding|null $branding */
                $branding = PartnerBranding::where('partner_id', $partner->id)->first();

                $brandName = $branding?->brand_name ?: $partner->name;
                $primaryColor = $branding?->primary_color ?: '#ec4899';
                $secondaryColor = $branding?->secondary_color ?: '#8b5cf6';
                $cssVariables = $branding?->getCssVariables() ?: sprintf(
                    ':root { --brand-primary: %s; --brand-secondary: %s; }',
                    $primaryColor,
                    $secondaryColor
                );

                return new EffectiveBrandingDto(
                    source: 'partner',
                    partner_id: $partner->id,
                    brand_name: $brandName,
                    tagline: $branding?->tagline,
                    logo_url: $branding?->getEffectiveLogoUrl(),
                    favicon_url: $branding?->getEffectiveFaviconUrl(),
                    primary_color: $primaryColor,
                    secondary_color: $secondaryColor,
                    support_email: $branding?->support_email ?: $partner->contact_email,
                    support_phone: $branding?->support_phone ?: $partner->contact_phone,
                    copyright_text: $branding?->copyright_text ?: sprintf('© %s %s. All rights reserved.', date('Y'), $brandName),
                    custom_css: $branding?->custom_css,
                    css_variables: $cssVariables,
                    is_white_labeled: true,
                );
            }
        }

        // 4. Fallback to Layer 1: Platform Branding
        $platformName = (string) config('app.name', 'MACCPRO ERP');
        $logoPath = (string) config('app.super_admin_logo_path', '');
        $faviconPath = (string) config('app.super_admin_favicon_path', '');
        $primaryColor = (string) config('app.brand_primary_color', '#ec4899');
        $secondaryColor = (string) config('app.brand_secondary_color', '#8b5cf6');

        $logoUrl = (! empty($logoPath) && Storage::disk('public')->exists($logoPath))
            ? Storage::disk('public')->url($logoPath)
            : null;

        $faviconUrl = (! empty($faviconPath) && Storage::disk('public')->exists($faviconPath))
            ? Storage::disk('public')->url($faviconPath)
            : null;

        $cssVariables = sprintf(
            ':root { --brand-primary: %s; --brand-secondary: %s; }',
            $primaryColor,
            $secondaryColor
        );

        return new EffectiveBrandingDto(
            source: 'platform',
            partner_id: null,
            brand_name: $platformName,
            tagline: (string) config('app.brand_tagline', ''),
            logo_url: $logoUrl,
            favicon_url: $faviconUrl,
            primary_color: $primaryColor,
            secondary_color: $secondaryColor,
            support_email: (string) config('app.super_admin_support_email', 'support@maccpro.com'),
            support_phone: (string) config('app.super_admin_support_phone', ''),
            copyright_text: sprintf('© %s %s. All rights reserved.', date('Y'), $platformName),
            custom_css: null,
            css_variables: $cssVariables,
            is_white_labeled: false,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\DeletePartnerDomainAction;
use App\Modules\Partner\Actions\RegisterPartnerDomainAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Actions\SetPrimaryPartnerDomainAction;
use App\Modules\Partner\Actions\UpdatePartnerBrandingAction;
use App\Modules\Partner\Actions\VerifyPartnerDomainDnsAction;
use App\Modules\Partner\Dtos\RegisterPartnerDomainDto;
use App\Modules\Partner\Dtos\UpdatePartnerBrandingDto;
use App\Modules\Partner\Models\PartnerDomain;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerBrandingController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected ResolveEffectiveBrandingAction $resolveBrandingAction,
        protected UpdatePartnerBrandingAction $updateBrandingAction,
        protected RegisterPartnerDomainAction $registerDomainAction,
        protected VerifyPartnerDomainDnsAction $verifyDomainAction,
        protected SetPrimaryPartnerDomainAction $setPrimaryDomainAction,
        protected DeletePartnerDomainAction $deleteDomainAction,
    ) {}

    /**
     * Show white-label branding configurations and custom domains.
     */
    public function index(): View
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->resolveBrandingAction->run($partner);
        $brandingModel = $partner->branding;
        $domains = $partner->domains()->get();

        return view('partner::branding.index', compact('partner', 'branding', 'brandingModel', 'domains'));
    }

    /**
     * Update partner white-label brand assets and theme colors.
     */
    public function update(Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $request->validate([
            'brand_name' => 'nullable|string|max:100',
            'tagline' => 'nullable|string|max:255',
            'logo_path' => 'nullable|string|max:255',
            'favicon_path' => 'nullable|string|max:255',
            'primary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'support_email' => 'nullable|email|max:255',
            'support_phone' => 'nullable|string|max:50',
            'copyright_text' => 'nullable|string|max:255',
            'custom_css' => 'nullable|string|max:10000',
        ]);

        $dto = UpdatePartnerBrandingDto::fromValidated($request->all(), $partner->id);

        $this->updateBrandingAction->run($dto);

        return redirect()->route('partner.branding.index')
            ->with('success', 'White-label branding settings updated successfully.');
    }

    /**
     * Register a new subdomain or custom domain.
     */
    public function addDomain(Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $request->validate([
            'domain' => 'required|string|max:255',
            'type' => 'required|string|in:subdomain,custom_apex,custom_subdomain',
            'is_primary' => 'nullable|boolean',
        ]);

        $dto = RegisterPartnerDomainDto::fromValidated($request->all(), $partner->id);

        $domain = $this->registerDomainAction->run($dto);

        $msg = $domain->isVerified()
            ? "Subdomain [{$domain->domain}] activated successfully."
            : "Domain [{$domain->domain}] registered. Please add the DNS TXT token to complete verification.";

        return redirect()->route('partner.branding.index')->with('success', $msg);
    }

    /**
     * Trigger DNS verification for a registered domain.
     */
    public function verifyDomain(int $domainId): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $domain = PartnerDomain::where('partner_id', $partner->id)->findOrFail($domainId);

        try {
            $this->verifyDomainAction->run($domain);

            return redirect()->route('partner.branding.index')
                ->with('success', "Domain [{$domain->domain}] has been verified and activated!");
        } catch (\Throwable $e) {
            return redirect()->route('partner.branding.index')
                ->with('error', "Verification failed: {$e->getMessage()}");
        }
    }

    /**
     * Designate domain as primary portal host.
     */
    public function setPrimaryDomain(int $domainId): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $domain = PartnerDomain::where('partner_id', $partner->id)->findOrFail($domainId);

        $this->setPrimaryDomainAction->run($domain);

        return redirect()->route('partner.branding.index')
            ->with('success', "Domain [{$domain->domain}] set as primary portal domain.");
    }

    /**
     * Delete a domain mapping.
     */
    public function deleteDomain(int $domainId): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $domain = PartnerDomain::where('partner_id', $partner->id)->findOrFail($domainId);

        $this->deleteDomainAction->run($domain);

        return redirect()->route('partner.branding.index')
            ->with('success', "Domain [{$domain->domain}] removed.");
    }
}

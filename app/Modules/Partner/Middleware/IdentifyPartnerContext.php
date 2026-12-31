<?php

declare(strict_types=1);

namespace App\Modules\Partner\Middleware;

use App\Modules\Partner\Contracts\PartnerRepositoryInterface;
use App\Modules\Partner\Models\PartnerDomain;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Services\PartnerContext;
use App\Support\TenantDomain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware that resolves and establishes the active Partner organization context
 * for the request lifecycle.
 */
class IdentifyPartnerContext
{
    public function __construct(
        protected PartnerContext $context,
        protected PartnerRepositoryInterface $partnerRepository,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Resolve from authenticated partner guard user
        $user = Auth::guard('partner')->user();
        if ($user instanceof PartnerUser) {
            $this->context->setStaffUser($user);

            return $next($request);
        }

        // 2. Resolve from X-Partner-Id or X-Partner-Slug header (API / programmatic)
        $partnerIdHeader = $request->header('X-Partner-Id');
        if ($partnerIdHeader && is_numeric($partnerIdHeader)) {
            $partner = $this->partnerRepository->findById((int) $partnerIdHeader);
            if ($partner) {
                $this->context->setPartner($partner);

                return $next($request);
            }
        }

        $partnerSlugHeader = $request->header('X-Partner-Slug');
        if ($partnerSlugHeader) {
            $partner = $this->partnerRepository->findBySlug($partnerSlugHeader);
            if ($partner) {
                $this->context->setPartner($partner);

                return $next($request);
            }
        }

        // 3. Resolve from route parameter {partner} or {partner_id}
        $routePartner = $request->route('partner') ?? $request->route('partner_id');
        if ($routePartner) {
            $partner = is_numeric($routePartner)
                ? $this->partnerRepository->findById((int) $routePartner)
                : $this->partnerRepository->findBySlug((string) $routePartner);

            if ($partner) {
                $this->context->setPartner($partner);

                return $next($request);
            }
        }

        // 4. Resolve from HTTP Host (Custom Domain or Branded Subdomain)
        $host = $request->getHost();
        if ($host) {
            $candidates = TenantDomain::lookupCandidates($host);
            $partnerDomain = PartnerDomain::active()
                ->whereIn('domain', $candidates)
                ->first();

            if ($partnerDomain && $partnerDomain->partner) {
                $this->context->setPartner($partnerDomain->partner);

                return $next($request);
            }
        }

        return $next($request);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partner\Middleware;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Services\PartnerContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware that ensures the active partner organization and current staff member
 * are in an active, operational status.
 */
class EnsurePartnerActive
{
    public function __construct(
        protected PartnerContext $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $partner = $this->context->getPartner();

        if ($partner === null) {
            abort(403, 'No active partner organization context found.');
        }

        if ($partner->status === PartnerStatus::SUSPENDED) {
            abort(403, 'Partner organization account is currently suspended. Please contact platform administration.');
        }

        if ($partner->status === PartnerStatus::TERMINATED) {
            abort(403, 'Partner organization account has been terminated.');
        }

        if (! $partner->isActive() && $partner->status !== PartnerStatus::APPROVED) {
            abort(403, 'Partner organization account is pending activation.');
        }

        $user = $this->context->getStaffUser();
        if ($user && ! $user->is_active) {
            abort(403, 'Your staff account has been deactivated.');
        }

        return $next($request);
    }
}

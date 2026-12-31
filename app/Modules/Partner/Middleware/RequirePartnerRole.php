<?php

declare(strict_types=1);

namespace App\Modules\Partner\Middleware;

use App\Modules\Partner\Services\PartnerContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware that restricts route access to specific Partner User Roles.
 *
 * Usage in routes: ->middleware('partner.role:partner_owner,partner_admin')
 */
class RequirePartnerRole
{
    public function __construct(
        protected PartnerContext $context,
    ) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $this->context->getStaffUser();

        if ($user === null) {
            abort(401, 'Unauthenticated partner staff member.');
        }

        $userRoleValue = $user->role->value;

        if (! empty($roles) && ! in_array($userRoleValue, $roles, true)) {
            abort(403, 'Your partner staff role does not have permission to access this resource.');
        }

        return $next($request);
    }
}

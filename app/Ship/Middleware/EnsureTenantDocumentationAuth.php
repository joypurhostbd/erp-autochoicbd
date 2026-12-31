<?php

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Services\DocumentationAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantDocumentationAuth
{
    public function __construct(
        private DocumentationAccessService $docsAccess
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->docsAccess->hasTenantAccess($request)) {
            return $next($request);
        }

        if (tenant()) {
            return redirect()->guest(route('tenant.login'));
        }

        return redirect()->guest(route('docs.tenant.login'));
    }
}

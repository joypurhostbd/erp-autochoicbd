<?php

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Services\DocumentationAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDocumentationAuth
{
    public function __construct(
        private DocumentationAccessService $docsAccess
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->docsAccess->isTenantOnlyAccess($request)) {
            return redirect()
                ->route('docs.tenant')
                ->with('error', 'This section is only available to administrators.');
        }

        if ($this->docsAccess->hasFullAccess($request)) {
            return $next($request);
        }

        return redirect()->guest(route('super-admin.login'));
    }
}

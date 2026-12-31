<?php

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApplyTenantRouteDefaults
{
    /**
     * Apply tenant route defaults for domain-parameterized tenant routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantParam = $request->route('tenant');

        if (! is_string($tenantParam) || $tenantParam === '') {
            $host = (string) $request->getHost();
            $centralDomain = (string) config('app.central_domain', 'localhost');

            if ($centralDomain !== '' && Str::endsWith($host, '.'.$centralDomain)) {
                $tenantParam = Str::before($host, '.'.$centralDomain);
            }
        }

        if (is_string($tenantParam) && $tenantParam !== '') {
            URL::defaults(['tenant' => $tenantParam]);
        }

        return $next($request);
    }
}

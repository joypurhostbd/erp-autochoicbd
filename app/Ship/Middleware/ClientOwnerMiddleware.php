<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ClientOwnerMiddleware
{
    /**
     * Handle an incoming request for central client/tenant owner portal.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('client.login');
        }

        $user = Auth::user();

        // Any authenticated central user (tenant owner or super admin) is allowed in client portal
        return $next($request);
    }
}

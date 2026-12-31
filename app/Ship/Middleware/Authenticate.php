<?php

namespace App\Ship\Middleware;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // For API routes, don't redirect - let exception handler return JSON
        if ($request->is('api/*') || $request->expectsJson()) {
            return null;
        }

        // For tenant routes, redirect to tenant login
        if (tenant()) {
            return route('tenant.login');
        }

        // For partner portal routes, redirect to partner login
        if ($request->is('partner*') || $request->routeIs('partner.*')) {
            return route('partner.login');
        }

        // For other routes, return null (let exception handler deal with it)
        return null;
    }

    /**
     * Handle an unauthenticated user.
     *
     * @param  Request  $request
     * @return void
     *
     * @throws AuthenticationException
     */
    protected function unauthenticated($request, array $guards)
    {
        // For API routes, throw exception that will be caught by exception handler
        if ($request->is('api/*') || $request->expectsJson()) {
            throw new AuthenticationException(
                'Unauthenticated.',
                $guards,
                $this->redirectTo($request)
            );
        }

        // For web routes, use default behavior
        throw new AuthenticationException(
            'Unauthenticated.',
            $guards,
            $this->redirectTo($request)
        );
    }
}

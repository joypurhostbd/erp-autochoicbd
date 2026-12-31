<?php

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCacheHeaders
{
    /**
     * Handle an incoming request.
     *
     * Set cache headers to expire after 10 minutes (600 seconds).
     * This ensures browser cache is cleared and fresh content is fetched after 10 minutes.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Skip cache headers for certain routes that should never be cached
        // Login, logout, authentication pages should have no-cache headers
        $noCacheRoutes = [
            'login',
            'logout',
            'register',
            'password.reset',
            'password.confirm',
            'verification.notice',
            'verification.verify',
        ];

        $currentRoute = $request->route()?->getName();
        $isAuthRoute = in_array($currentRoute, $noCacheRoutes) ||
                       $request->is('login') ||
                       $request->is('logout') ||
                       $request->is('register') ||
                       $request->is('password/*') ||
                       $request->is('email/verify/*');

        // For authentication routes, set no-cache headers
        // Don't override if response already has no-cache headers set
        if ($isAuthRoute && ! $response->headers->has('Cache-Control')) {
            $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');

            return $response;
        }

        // If response already has Cache-Control headers set, don't override them
        // This allows specific controllers to set their own cache headers
        if ($response->headers->has('Cache-Control')) {
            return $response;
        }

        // For API routes, set shorter cache (5 minutes) or no-cache based on response type
        if ($request->is('api/*') || $request->expectsJson()) {
            // API responses with JSON data - shorter cache time
            $response->headers->set('Cache-Control', 'max-age=300, must-revalidate, private');
            $response->headers->set('Pragma', 'private');
            $expires = gmdate('D, d M Y H:i:s', time() + 300).' GMT';
            $response->headers->set('Expires', $expires);

            return $response;
        }

        // For regular web pages, set cache headers for 10 minutes (600 seconds)
        // After 10 minutes, browser will fetch fresh content from server
        $response->headers->set('Cache-Control', 'max-age=600, must-revalidate, public');
        $response->headers->set('Pragma', 'public');

        // Set Expires header (10 minutes from now)
        $expires = gmdate('D, d M Y H:i:s', time() + 600).' GMT';
        $response->headers->set('Expires', $expires);

        // Add ETag for better cache validation (only if response has content)
        if ($response->getContent()) {
            $response->headers->set('ETag', md5($response->getContent()));
        }

        // Set Last-Modified header
        $response->headers->set('Last-Modified', gmdate('D, d M Y H:i:s', time()).' GMT');

        return $response;
    }
}

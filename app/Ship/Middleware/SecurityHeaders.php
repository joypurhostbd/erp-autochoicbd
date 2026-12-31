<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 19: Security Hardening — Security Headers Middleware
 *
 * Adds security headers to all responses to protect against
 * common web vulnerabilities.
 */
class SecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Clickjacking protection
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // XSS protection (legacy browsers)
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Referrer policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions policy (restrict browser features)
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Content Security Policy (basic)
        //
        // The layouts load Alpine.js (jsDelivr) and Font Awesome / webfonts
        // (cdnjs, Google Fonts) from CDNs. Those hosts must be allowlisted or the
        // browser silently drops them — which kills every Alpine directive
        // (x-data / @click / x-show) and leaves all icons unrendered.
        //
        // https://cdn.tailwindcss.com is deliberately NOT allowlisted. It serves
        // Tailwind v3, while public/css/tailwind.min.css is a v4 build; loading
        // both makes their --tw-gradient-* contracts collide and every
        // `bg-gradient-to-* from-[#hex] to-[#hex]` card resolves to a fully
        // transparent gradient (white text on white — the dashboard KPI cards).
        // The local v4 build already covers these utilities on its own.
        $response->headers->set('Content-Security-Policy', implode(' ', [
            "default-src 'self';",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net;",
            "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com https://fonts.bunny.net;",
            "img-src 'self' data: blob: https:;",
            "font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com https://fonts.bunny.net;",
        ]));

        // Strict Transport Security (HTTPS only)
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}

<?php

namespace App\Ship\Middleware;

use App\Modules\Settings\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyTenantCurrencyDisplay
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('super-admin*') || ! function_exists('tenant') || ! tenant() || ! tenant('id')) {
            return $response;
        }

        $currency = (string) Setting::getValue('currency', 'BDT');
        if ($currency === '' || strtoupper($currency) === 'BDT') {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (! str_contains($contentType, 'text/html') && ! str_contains($contentType, 'application/json')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return $response;
        }

        $symbol = $this->currencySymbol($currency);

        // Replace common hardcoded BDT display patterns in HTML and JSON messages.
        $search = [
            ' BDT.',
            ' BDT,',
            ' BDT)',
            ' BDT<',
            '(BDT)',
            '>BDT<',
            ' BDT ',
            '৳',
        ];
        $replace = [
            ' '.$currency.'.',
            ' '.$currency.',',
            ' '.$currency.')',
            ' '.$currency.'<',
            '('.$currency.')',
            '>'.$currency.'<',
            ' '.$currency.' ',
            $symbol,
        ];

        $content = str_replace($search, $replace, $content);
        $response->setContent($content);

        return $response;
    }

    private function currencySymbol(string $currency): string
    {
        return match (strtoupper($currency)) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            default => strtoupper($currency),
        };
    }
}

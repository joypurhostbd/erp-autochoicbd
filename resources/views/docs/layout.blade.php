<!DOCTYPE html>
<html lang="en">
<head>
    @php
        $brandName = config('app.name', 'Maccpro');
        $brandColor = config('app.brand_primary_color', '#f97316');
        $logoPath = (string) config('app.super_admin_logo_path', '');
        $faviconPath = (string) config('app.super_admin_favicon_path', '');
        $logoUrl = $logoPath !== ''
            ? (str_starts_with($logoPath, 'branding/') && \Illuminate\Support\Facades\Route::has('branding.asset')
                ? route('branding.asset', ['path' => $logoPath])
                : (str_starts_with($logoPath, 'branding/') ? null : url('storage/' . $logoPath)))
            : null;
        $faviconUrl = $faviconPath !== ''
            ? (str_starts_with($faviconPath, 'branding/') && \Illuminate\Support\Facades\Route::has('branding.asset')
                ? route('branding.asset', ['path' => $faviconPath])
                : (str_starts_with($faviconPath, 'branding/') ? null : url('storage/' . $faviconPath)))
            : null;
        $centralDomains = array_values(array_filter(array_map(
            static fn ($domain) => strtolower(trim((string) $domain)),
            config('tenancy.central_domains', [])
        )));
        $currentHost = strtolower((string) request()->getHost());
        $isCentralHost = in_array($currentHost, $centralDomains, true)
            || in_array($currentHost, ['127.0.0.1', 'localhost'], true);
        $isTenantContext = ! $isCentralHost;
        $docsAccess = app(\App\Modules\SuperAdmin\Services\DocumentationAccessService::class);
        $hasFullDocsAccess = $docsAccess->hasFullAccess(request());
        $isTenantOnlyDocs = $docsAccess->isTenantOnlyAccess(request());
        $allDocLinks = \Illuminate\Support\Facades\Route::has('super-admin.documentation.index')
            ? array_map(static fn (array $guide) => [
                'label' => $guide['label'],
                'url' => route($guide['route']),
                'route' => $guide['route'],
                'icon' => $guide['icon'],
            ], \App\Modules\SuperAdmin\UI\WEB\Controllers\DocumentationController::guideLinks())
            : [
                ['label' => 'Installation', 'url' => url('/docs/installation'), 'route' => 'docs.installation', 'icon' => 'fa-server'],
                ['label' => 'Super Admin', 'url' => url('/docs/super-admin'), 'route' => 'docs.super-admin', 'icon' => 'fa-shield-halved'],
                ['label' => 'Tenant Guide', 'url' => url('/docs/tenant'), 'route' => 'docs.tenant', 'icon' => 'fa-store'],
                ['label' => 'Database', 'url' => url('/docs/database'), 'route' => 'docs.database', 'icon' => 'fa-database'],
            ];
        $tenantDocUrl = $isTenantContext && \Illuminate\Support\Facades\Route::has('documentation.index')
            ? url('/documentation')
            : url('/docs/tenant');
        $tenantDocLink = [['label' => 'Tenant Guide', 'url' => $tenantDocUrl, 'route' => 'docs.tenant', 'route_alt' => 'documentation.index', 'icon' => 'fa-store']];
        $docLinks = ($hasFullDocsAccess && ! $isTenantContext)
            ? $allDocLinks
            : $tenantDocLink;
        if ($isTenantContext && auth()->check()) {
            $docsLogoutRoute = 'tenant.logout';
        } elseif ($isTenantOnlyDocs) {
            $docsLogoutRoute = 'docs.tenant.logout';
        } elseif ($hasFullDocsAccess && \Illuminate\Support\Facades\Route::has('super-admin.logout')) {
            $docsLogoutRoute = 'super-admin.logout';
        } else {
            $docsLogoutRoute = 'docs.tenant.logout';
        }
        $docsUserEmail = session('docs_user_email')
            ?? (auth()->check() ? auth()->user()->email : null);
        $isDocLinkActive = static function (array $link): bool {
            return request()->routeIs($link['route'])
                || (! empty($link['route_alt']) && request()->routeIs($link['route_alt']));
        };
        $embeddedPanel = false;
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Documentation') — {{ $brandName }}</title>
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: {
                            DEFAULT: '{{ $brandColor }}',
                            50: 'color-mix(in srgb, {{ $brandColor }} 8%, white)',
                            100: 'color-mix(in srgb, {{ $brandColor }} 15%, white)',
                            600: '{{ $brandColor }}',
                            700: 'color-mix(in srgb, {{ $brandColor }} 85%, black)',
                        }
                    },
                    boxShadow: {
                        soft: '0 4px 24px -4px rgba(15, 23, 42, 0.08)',
                        card: '0 10px 40px -12px rgba(15, 23, 42, 0.12)',
                    }
                }
            }
        };
    </script>
    @include('docs.partials.content-styles')
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    @include('docs.partials.page-body')
</body>
</html>

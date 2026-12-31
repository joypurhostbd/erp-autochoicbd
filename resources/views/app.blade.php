<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Cache Control: Browser cache expires after 10 minutes -->
    <meta http-equiv="Cache-Control" content="max-age=600, must-revalidate, public">
    <meta http-equiv="Pragma" content="public">
    <meta http-equiv="Expires" content="{{ gmdate('D, d M Y H:i:s', time() + 600) }} GMT">
    <title>{{ config('app.name', 'POS System') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/js/app.jsx'])
    <script>
        window.tenantId = '{{ tenant("id") ?? "Central" }}';
        window.appUrl = '{{ config("app.url") }}';
        
        // Debug: Check if React loaded
        window.addEventListener('load', function() {
            console.log('Page loaded');
            console.log('Tenant ID:', window.tenantId);
            console.log('Scripts loaded:', document.scripts.length);
            
            // Check if React app script loaded
            const scripts = Array.from(document.scripts);
            const reactScript = scripts.find(s => s.src && s.src.includes('app-'));
            console.log('React script found:', reactScript ? reactScript.src : 'NOT FOUND');
            
            if (!document.getElementById('app').hasChildNodes() || document.getElementById('app').innerHTML.includes('Loading React app')) {
                console.error('React app did not mount!');
                console.error('App container HTML:', document.getElementById('app').innerHTML);
            }
        });
        
        // Check for errors immediately
        window.addEventListener('error', function(e) {
            console.error('Script error:', e.filename, e.lineno, e.message);
        });
    </script>
</head>
<body>
    <div id="app">
        <div style="padding: 20px; text-align: center;">
            <p>Loading React app...</p>
            <p>If this message persists, check the browser console for errors.</p>
        </div>
    </div>
</body>
</html>


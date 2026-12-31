<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $appName = config('app.name', 'Application');
        $supportEmail = config('app.super_admin_support_email', '');
        $supportPhone = config('app.super_admin_support_phone', '');
        $brandPrimaryColor = config('app.brand_primary_color', '#f97316');
        $brandTagline = config('app.brand_tagline', 'Multi-tenant POS Platform');
        $maintenanceTitle = config('app.maintenance_title', 'We’ll Be Back Shortly');
    @endphp
    <title>{{ $maintenanceTitle }}</title>
    <style>
        :root {
            --bg-1: #111827;
            --bg-2: #1f2937;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #475569;
            --accent: {{ $brandPrimaryColor }};
            --accent-dark: {{ $brandPrimaryColor }};
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, var(--bg-1), var(--bg-2));
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: var(--text);
        }

        .card {
            width: 100%;
            max-width: 700px;
            background: var(--card);
            border-radius: 20px;
            box-shadow: 0 25px 55px rgba(0, 0, 0, 0.35);
            overflow: hidden;
        }

        .hero {
            background: linear-gradient(90deg, color-mix(in srgb, var(--accent) 75%, white), var(--accent));
            color: #fff;
            padding: 28px 26px;
        }

        .hero h1 {
            margin: 0;
            font-size: 30px;
            line-height: 1.2;
            font-weight: 800;
        }

        .hero p {
            margin: 8px 0 0;
            font-size: 14px;
            opacity: 0.95;
        }

        .content {
            padding: 26px;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fff7ed;
            color: var(--accent-dark);
            border: 1px solid #fed7aa;
            border-radius: 999px;
            padding: 7px 12px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .content h2 {
            margin: 18px 0 8px;
            font-size: 22px;
        }

        .content p {
            margin: 0;
            color: var(--muted);
            line-height: 1.6;
            font-size: 15px;
        }

        .note {
            margin-top: 16px;
            padding: 12px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            color: #334155;
            font-size: 13px;
        }

        .unlock {
            margin-top: 18px;
            padding: 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
        }

        .unlock h3 {
            margin: 0 0 8px;
            font-size: 14px;
            color: #0f172a;
        }

        .unlock p {
            margin: 0 0 10px;
            color: #64748b;
            font-size: 12px;
        }

        .unlock-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .unlock input {
            flex: 1;
            min-width: 200px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 14px;
        }

        .unlock button {
            border: 0;
            border-radius: 10px;
            background: var(--accent);
            color: #fff;
            font-weight: 700;
            font-size: 13px;
            padding: 10px 14px;
            cursor: pointer;
        }

        .unlock button:hover {
            background: var(--accent-dark);
        }

        .footer {
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            color: #64748b;
            font-size: 13px;
        }

        .support {
            margin-top: 14px;
            color: #475569;
            font-size: 12px;
            display: grid;
            gap: 4px;
        }
    </style>
</head>
<body>
    <main class="card">
        <section class="hero">
            <h1>{{ $maintenanceTitle }}</h1>
            <p>{{ $appName }} • {{ $brandTagline ?: 'Our system is currently under scheduled maintenance.' }}</p>
        </section>
        <section class="content">
            <div class="status">Maintenance in Progress</div>
            <h2>Service temporarily unavailable</h2>
            <p>
                {{ config('app.super_admin_maintenance_message', 'We are improving performance and reliability. Please check back in a few minutes.') }}
                Thank you for your patience.
            </p>
            <div class="note">
                If you are a system administrator, use your secret maintenance bypass URL to continue.
            </div>
            <div class="unlock">
                <h3>Admin Recovery</h3>
                <p>Enter master password to enable the system immediately.</p>
                <form method="POST" action="/maintenance/unlock">
                    <div class="unlock-row">
                        <input type="password" name="master_password" placeholder="Master password" required autocomplete="off">
                        <button type="submit">Enable System</button>
                    </div>
                </form>
            </div>
            @if($supportEmail !== '' || $supportPhone !== '')
            <div class="support">
                @if($supportEmail !== '')
                    <div>Support Email: {{ $supportEmail }}</div>
                @endif
                @if($supportPhone !== '')
                    <div>Support Phone: {{ $supportPhone }}</div>
                @endif
            </div>
            @endif
            <div class="footer">
                <span>HTTP 503</span>
                <span>•</span>
                <span>Maintenance mode enabled</span>
            </div>
        </section>
    </main>
</body>
</html>


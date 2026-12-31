<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Tenant Login | {{ config('app.name', 'MAccPro ERP') }}</title>
    
    <!-- Local & Fallback Style Sheets -->
    <link rel="stylesheet" href="{{ asset('css/tailwind.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-fallback.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        /* ==========================================================================
           Enterprise Standalone & Resilient CSS (Guaranteed Pixel-Perfect Styling)
           ========================================================================== */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --brand-primary: #f97316;
            --brand-primary-hover: #ea580c;
            --brand-dark: #0f172a;
            --brand-navy: #090d16;
            --surface-card: #ffffff;
            --border-light: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: radial-gradient(at 0% 0%, rgba(249, 115, 22, 0.12) 0px, transparent 50%),
                        radial-gradient(at 100% 0%, rgba(15, 23, 42, 0.10) 0px, transparent 50%),
                        radial-gradient(at 100% 100%, rgba(251, 146, 60, 0.10) 0px, transparent 50%),
                        radial-gradient(at 0% 100%, rgba(30, 41, 59, 0.08) 0px, transparent 50%),
                        #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: var(--text-main);
            line-height: 1.5;
        }

        /* Ambient Glow Circles */
        .ambient-glow-1 {
            position: fixed;
            top: -10%;
            left: -10%;
            width: 450px;
            height: 450px;
            background: rgba(249, 115, 22, 0.18);
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }
        .ambient-glow-2 {
            position: fixed;
            bottom: -10%;
            right: -10%;
            width: 450px;
            height: 450px;
            background: rgba(15, 23, 42, 0.12);
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }

        /* Main Container */
        .login-container {
            width: 100%;
            max-width: 1020px;
            position: relative;
            z-index: 10;
            margin: auto;
        }

        .login-card-wrapper {
            background: #ffffff;
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.18), 0 0 0 1px rgba(226, 232, 240, 0.8);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr;
        }

        @media (min-width: 1024px) {
            .login-card-wrapper {
                grid-template-columns: 5fr 7fr;
            }
        }

        /* Left Side Hero Panel */
        .hero-panel {
            background: linear-gradient(145deg, #020617 0%, #0f172a 50%, #1e293b 100%);
            color: #ffffff;
            padding: 2.5rem 2.25rem;
            display: none;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        @media (min-width: 1024px) {
            .hero-panel {
                display: flex;
            }
        }

        .hero-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(249, 115, 22, 0.15) 1px, transparent 1px);
            background-size: 20px 20px;
            opacity: 0.3;
            pointer-events: none;
        }

        .hero-brand {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            margin-bottom: 1.75rem;
            position: relative;
            z-index: 2;
        }

        .hero-brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 0.875rem;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.25rem;
            box-shadow: 0 10px 15px -3px rgba(249, 115, 22, 0.35);
        }

        .hero-brand-title {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: #ffffff;
            line-height: 1.2;
        }

        .hero-brand-title span {
            color: #fb923c;
        }

        .hero-brand-subtitle {
            font-size: 0.75rem;
            color: #94a3b8;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            font-weight: 600;
        }

        .tenant-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.875rem;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 9999px;
            font-size: 0.75rem;
            color: #e2e8f0;
            margin-bottom: 1.75rem;
            backdrop-filter: blur(8px);
            position: relative;
            z-index: 2;
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulseGreen 2s infinite;
        }

        @keyframes pulseGreen {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        .hero-headline {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.3;
            margin-bottom: 0.75rem;
            position: relative;
            z-index: 2;
        }

        .hero-desc {
            font-size: 0.875rem;
            color: #cbd5e1;
            line-height: 1.5;
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 2;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.875rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0.75rem;
            margin-bottom: 0.65rem;
            font-size: 0.8rem;
            color: #e2e8f0;
            position: relative;
            z-index: 2;
        }

        .feature-icon {
            width: 26px;
            height: 26px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            flex-shrink: 0;
        }

        .feature-icon.pos { background: rgba(249, 115, 22, 0.25); color: #fb923c; }
        .feature-icon.stock { background: rgba(16, 185, 129, 0.25); color: #34d399; }
        .feature-icon.acc { background: rgba(6, 182, 212, 0.25); color: #22d3ee; }

        .hero-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1.25rem;
            margin-top: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.75rem;
            color: #94a3b8;
            position: relative;
            z-index: 2;
        }

        /* Right Side Form Panel */
        .form-panel {
            padding: 2.25rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background-color: #ffffff;
        }

        @media (min-width: 640px) {
            .form-panel {
                padding: 2.75rem 2.5rem;
            }
        }

        .mobile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #f1f5f9;
        }

        @media (min-width: 1024px) {
            .mobile-header {
                display: none;
            }
        }

        .form-title {
            font-size: 1.625rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.025em;
            margin-bottom: 0.35rem;
        }

        .form-subtitle {
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 1.5rem;
        }

        /* Form Inputs & Groups */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
            margin-bottom: 0.45rem;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 1rem;
            color: #94a3b8;
            font-size: 0.95rem;
            pointer-events: none;
        }

        .form-input {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.75rem;
            font-size: 0.925rem;
            color: #0f172a;
            background-color: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 0.75rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-input:focus {
            background-color: #ffffff;
            border-color: #f97316;
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.12);
        }

        .form-input.is-invalid {
            border-color: #ef4444;
            background-color: #fff5f5;
        }

        .input-toggle-btn {
            position: absolute;
            right: 0.85rem;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.35rem;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-toggle-btn:hover {
            color: #475569;
        }

        .error-message {
            font-size: 0.75rem;
            color: #dc2626;
            margin-top: 0.35rem;
            font-weight: 500;
        }

        /* Checkbox & Options */
        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .checkbox-label {
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            font-size: 0.825rem;
            color: #475569;
            user-select: none;
        }

        .checkbox-input {
            width: 1.05rem;
            height: 1.05rem;
            border-radius: 0.35rem;
            border: 1.5px solid #cbd5e1;
            accent-color: #f97316;
            cursor: pointer;
            margin-right: 0.5rem;
        }

        /* Primary Submit Button */
        .btn-submit {
            width: 100%;
            padding: 0.95rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            border: none;
            border-radius: 0.75rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 10px 20px -5px rgba(249, 115, 22, 0.35);
            transition: all 0.2s ease;
        }

        .btn-submit:hover:not(:disabled) {
            background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
            box-shadow: 0 12px 24px -5px rgba(249, 115, 22, 0.45);
            transform: translateY(-1px);
        }

        .btn-submit:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-submit:disabled {
            opacity: 0.55;
            cursor: not-allowed;
            box-shadow: none;
        }

        /* Alerts Styling */
        .alert-box {
            padding: 0.875rem 1rem;
            border-radius: 0.75rem;
            margin-bottom: 1.25rem;
            font-size: 0.825rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            animation: alertSlide 0.3s ease-out;
        }

        @keyframes alertSlide {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fee2e2;
            color: #991b1b;
        }

        .alert-warning {
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            color: #92400e;
        }

        .alert-success {
            background-color: #ecfdf5;
            border: 1px solid #d1fae5;
            color: #065f46;
        }

        .super-admin-box {
            background-color: #eef2ff;
            border: 1px solid #e0e7ff;
            border-radius: 0.875rem;
            padding: 1.15rem;
            margin-bottom: 1.5rem;
        }

        .super-admin-btn {
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #ffffff;
            background-color: #4f46e5;
            border: none;
            border-radius: 0.65rem;
            cursor: pointer;
            margin-top: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: background-color 0.2s ease;
        }

        .super-admin-btn:hover {
            background-color: #4338ca;
        }

        .or-divider {
            position: relative;
            text-align: center;
            margin: 1.25rem 0;
        }

        .or-divider::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background-color: #cbd5e1;
        }

        .or-divider span {
            position: relative;
            background-color: #eef2ff;
            padding: 0 0.75rem;
            font-size: 0.75rem;
            color: #6366f1;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* Register & Footer */
        .register-text {
            text-align: center;
            font-size: 0.825rem;
            color: #64748b;
            margin-top: 1.25rem;
        }

        .register-link {
            color: #f97316;
            font-weight: 600;
            text-decoration: none;
            margin-left: 0.25rem;
        }

        .register-link:hover {
            color: #ea580c;
            text-decoration: underline;
        }

        .form-footer {
            border-top: 1px solid #f1f5f9;
            padding-top: 1.25rem;
            margin-top: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.75rem;
            color: #94a3b8;
        }

        @media (min-width: 640px) {
            .form-footer {
                flex-direction: row;
            }
        }

        .hidden {
            display: none !important;
        }

        .spinner-icon {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.75s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <!-- Ambient Glowing Orbs -->
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <!-- Main Container -->
    <div class="login-container">
        <div class="login-card-wrapper">
            
            <!-- Left Hero Section (Enterprise Showcase) -->
            <div class="hero-panel">
                <div>
                    <!-- Brand Top -->
                    <div class="hero-brand">
                        <div class="hero-brand-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                <polyline points="2 17 12 22 22 17"></polyline>
                                <polyline points="2 12 12 17 22 12"></polyline>
                            </svg>
                        </div>
                        <div>
                            <div class="hero-brand-title">MAccPro <span>ERP</span></div>
                            <div class="hero-brand-subtitle">Enterprise Edition</div>
                        </div>
                    </div>

                    <!-- Dynamic Tenant Environment Pill -->
                    @if(tenant())
                    <div class="tenant-pill">
                        <div class="pulse-dot"></div>
                        <span>Tenant: <strong>{{ tenant('id') }}</strong></span>
                    </div>
                    @endif

                    <h1 class="hero-headline">Powering Modern Business Operations &amp; Intelligence</h1>
                    <p class="hero-desc">
                        Unified point of sale, multi-warehouse inventory, double-entry accounting, and real-time business telemetry.
                    </p>

                    <!-- Feature List -->
                    <div class="feature-item">
                        <div class="feature-icon pos">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                        </div>
                        <span>Ultra-Fast POS &amp; Offline-Resilient Checkout</span>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon stock">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            </svg>
                        </div>
                        <span>Multi-Branch Real-Time Inventory &amp; Batches</span>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon acc">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="20" x2="18" y2="10"></line>
                                <line x1="12" y1="20" x2="12" y2="4"></line>
                                <line x1="6" y1="20" x2="6" y2="14"></line>
                            </svg>
                        </div>
                        <span>Strict Double-Entry General Ledger &amp; Auditing</span>
                    </div>
                </div>

                <!-- Footer Meta -->
                <div class="hero-footer">
                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <span>Tenant Isolated DB</span>
                    </div>
                    <div id="liveClock">--:--:-- UTC</div>
                </div>
            </div>

            <!-- Right Form Section -->
            <div class="form-panel">
                <div>
                    <!-- Mobile Brand Header -->
                    <div class="mobile-header">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <div class="hero-brand-icon" style="width: 36px; height: 36px; font-size: 1rem;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                    <polyline points="2 17 12 22 22 17"></polyline>
                                </svg>
                            </div>
                            <div>
                                <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">MAccPro <span style="color: #f97316;">ERP</span></div>
                                <div style="font-size: 0.7rem; color: #64748b;">Tenant Workspace</div>
                            </div>
                        </div>
                        @if(tenant())
                        <div class="tenant-pill" style="margin-bottom: 0; background: #fff7ed; border-color: #fed7aa; color: #c2410c;">
                            <div class="pulse-dot"></div>
                            <span>{{ tenant('id') }}</span>
                        </div>
                        @endif
                    </div>

                    <!-- Title Header -->
                    <h2 class="form-title">Sign In to Workspace</h2>
                    <p class="form-subtitle">Enter your verified credentials to access your ERP portal.</p>

                    <!-- Alert Messages -->
                    @if(isset($tenantStatusError) && $tenantStatusError)
                        <div class="alert-box alert-error">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; margin-top: 1px;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                            </svg>
                            <div>
                                <strong style="display: block; margin-bottom: 2px;">Workspace Access Restricted</strong>
                                <span>{{ $tenantStatusError }}</span>
                            </div>
                        </div>
                    @endif

                    @if(isset($tenantStatusWarning) && $tenantStatusWarning && (!isset($tenantStatusError) || !$tenantStatusError))
                        <div class="alert-box alert-warning">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; margin-top: 1px;">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                            <div>
                                <strong style="display: block; margin-bottom: 2px;">Subscription Notice</strong>
                                <span>{{ $tenantStatusWarning }}</span>
                            </div>
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert-box alert-success auto-dismiss-alert">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                            <div>{{ session('success') }}</div>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert-box alert-error auto-dismiss-alert">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert-box alert-error">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; margin-top: 1px;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="15" y1="9" x2="9" y2="15"></line>
                                <line x1="9" y1="9" x2="15" y2="15"></line>
                            </svg>
                            <div>
                                <strong style="display: block; margin-bottom: 4px;">Authentication failed</strong>
                                <ul style="padding-left: 1.2rem; font-size: 0.775rem;">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <!-- Login Form -->
                    <form method="POST" action="{{ route('tenant.login.post') }}" id="loginForm" @if(isset($tenantStatusError) && $tenantStatusError) onsubmit="return false;" @endif>
                        @csrf

                        <!-- Super Admin Master Password Flow -->
                        @if(isset($isSuperAdmin) && $isSuperAdmin)
                            <div class="super-admin-box">
                                <div style="display: flex; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.75rem;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    </svg>
                                    <div>
                                        <div style="font-size: 0.75rem; font-weight: 700; color: #3730a3; text-transform: uppercase;">Super Admin Elevated Session</div>
                                        <div style="font-size: 0.75rem; color: #4338ca;">Use your master password to authenticate directly into this tenant.</div>
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: 0;">
                                    <label for="master_password" class="form-label" style="color: #3730a3;">Master Password *</label>
                                    <div class="input-wrapper">
                                        <span class="input-icon-left">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="m21 2-2 2m-6 6 7 7-4 4-7-7"></path>
                                            </svg>
                                        </span>
                                        <input 
                                            type="password" 
                                            id="master_password" 
                                            name="master_password" 
                                            required 
                                            autofocus
                                            placeholder="Enter master authorization key"
                                            class="form-input"
                                            style="background: #ffffff; border-color: #c7d2fe;"
                                        >
                                        <button type="button" onclick="togglePassword('master_password')" class="input-toggle-btn" tabindex="-1">
                                            <svg id="master_password_icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                    </div>
                                    @error('master_password')
                                        <div class="error-message">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button 
                                    type="submit" 
                                    class="super-admin-btn"
                                    @if(isset($tenantStatusError) && $tenantStatusError) disabled @endif
                                >
                                    Authorize with Master Key
                                </button>

                                <div class="or-divider">
                                    <span>Or standard tenant user login</span>
                                </div>
                            </div>
                        @endif

                        <!-- Email Input -->
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <div class="input-wrapper">
                                <span class="input-icon-left">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                    </svg>
                                </span>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    value="{{ old('email') }}" 
                                    @if(!isset($isSuperAdmin) || !$isSuperAdmin) required autofocus @endif
                                    autocomplete="email"
                                    placeholder="user@yourdomain.com"
                                    class="form-input @error('email') is-invalid @enderror"
                                >
                            </div>
                            @error('email')
                                <div class="error-message">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Password Input -->
                        <div class="form-group">
                            <label for="password" class="form-label">Password *</label>
                            <div class="input-wrapper">
                                <span class="input-icon-left">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                </span>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    @if(!isset($isSuperAdmin) || !$isSuperAdmin) required @endif
                                    autocomplete="current-password"
                                    placeholder="••••••••••••"
                                    class="form-input @error('password') is-invalid @enderror"
                                >
                                <button type="button" onclick="togglePassword('password')" class="input-toggle-btn" tabindex="-1">
                                    <svg id="password_icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <div class="error-message">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Options / Remember Me -->
                        <div class="form-options">
                            <label class="checkbox-label">
                                <input type="checkbox" id="remember" name="remember" value="1" class="checkbox-input">
                                <span>Remember this browser</span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button 
                            type="submit" 
                            id="submitBtn" 
                            class="btn-submit"
                            @if(isset($tenantStatusError) && $tenantStatusError) disabled @endif
                        >
                            <span id="submitText">Sign In to Dashboard &rarr;</span>
                            <span id="submitLoader" class="hidden">
                                <span class="spinner-icon"></span>
                                <span>Authenticating...</span>
                            </span>
                        </button>

                        <!-- Registration Link -->
                        @if(Route::has('tenant.register'))
                        <div class="register-text">
                            Need a new workspace account?
                            <a href="{{ route('tenant.register') }}" class="register-link">Register Workspace</a>
                        </div>
                        @endif
                    </form>
                </div>

                <!-- Footer Security Meta -->
                <div class="form-footer">
                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span>256-bit Encrypted Session</span>
                    </div>
                    <div>
                        &copy; {{ date('Y') }} {{ config('app.name', 'MAccPro ERP') }}. All rights reserved.
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Password Visibility Toggle with Native SVG support
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(inputId + '_icon');
            if (!input || !icon) return;

            if (input.type === 'password') {
                input.type = 'text';
                // Eye slash SVG
                icon.innerHTML = '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path><line x1="2" y1="2" x2="22" y2="22"></line>';
            } else {
                input.type = 'password';
                // Regular eye SVG
                icon.innerHTML = '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }

        // Live Clock in UTC
        function updateLiveClock() {
            const clockEl = document.getElementById('liveClock');
            if (clockEl) {
                const now = new Date();
                clockEl.textContent = now.toUTCString().slice(17, 25) + ' UTC';
            }
        }
        setInterval(updateLiveClock, 1000);
        updateLiveClock();

        // Form Submit Loading State
        const form = document.getElementById('loginForm');
        if (form) {
            form.addEventListener('submit', function() {
                @if(isset($tenantStatusError) && $tenantStatusError)
                return false;
                @endif

                const submitBtn = document.getElementById('submitBtn');
                const submitText = document.getElementById('submitText');
                const submitLoader = document.getElementById('submitLoader');

                if (submitBtn) submitBtn.disabled = true;
                if (submitText) submitText.classList.add('hidden');
                if (submitLoader) submitLoader.classList.remove('hidden');

                @if(isset($isSuperAdmin) && $isSuperAdmin)
                const masterPassword = document.getElementById('master_password')?.value;
                if (masterPassword) {
                    const emailField = document.getElementById('email');
                    const passwordField = document.getElementById('password');
                    if (emailField) emailField.removeAttribute('required');
                    if (passwordField) passwordField.removeAttribute('required');
                }
                @endif
            });
        }

        // Auto-dismiss Alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.auto-dismiss-alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-6px)';
                setTimeout(function() {
                    alert.remove();
                }, 400);
            });
        }, 5000);
    </script>
</body>
</html>

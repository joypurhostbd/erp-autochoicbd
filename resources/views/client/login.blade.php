<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Portal Sign In - {{ config('app.name', 'MaccPro ERP') }}</title>
    
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                        }
                    }
                }
            };
        }
    </script>
</head>
<body class="h-full flex items-center justify-center p-4 font-sans bg-slate-950 text-slate-100">
    <div class="w-full max-w-md">
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-orange-600 border border-orange-500 flex items-center justify-center text-white text-2xl font-black mx-auto mb-3 shadow-md">
                <i class="fas fa-cubes"></i>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">{{ config('app.name', 'MaccPro ERP') }}</h1>
            <p class="text-xs text-slate-400 mt-1">Tenant Owner &amp; Client Management Portal</p>
        </div>

        <!-- Login Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-2xl">
            <div class="mb-6 border-b border-slate-800 pb-4">
                <h2 class="text-base font-bold text-white">Sign In to Your Account</h2>
                <p class="text-xs text-slate-400 mt-0.5">Manage your stores, subscriptions, and invoices.</p>
            </div>

            @if($errors->any())
                <div class="mb-5 bg-rose-500/10 border border-rose-500/30 text-rose-300 px-4 py-3 rounded-xl text-xs">
                    <div class="font-bold mb-1 flex items-center gap-1.5">
                        <i class="fas fa-circle-exclamation"></i> Authentication Failed
                    </div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 bg-rose-500/10 border border-rose-500/30 text-rose-300 px-4 py-3 rounded-xl text-xs flex items-center gap-2">
                    <i class="fas fa-circle-exclamation text-rose-400"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('client.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-2xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                        Account Email Address
                    </label>
                    <div class="relative rounded-xl">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fas fa-envelope text-slate-500 text-xs"></i>
                        </div>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                               class="block w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2.5 pl-9 pr-3 text-xs text-white placeholder-slate-500 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 font-medium"
                               placeholder="owner@yourcompany.com">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-2xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                        Password
                    </label>
                    <div class="relative rounded-xl">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fas fa-lock text-slate-500 text-xs"></i>
                        </div>
                        <input type="password" name="password" id="password" required
                               class="block w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2.5 pl-9 pr-3 text-xs text-white placeholder-slate-500 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 font-medium"
                               placeholder="••••••••••••">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center text-slate-400 hover:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-700 bg-slate-800 text-orange-500 focus:ring-orange-500 mr-2">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold py-2.5 px-4 text-xs shadow-md transition-colors mt-2">
                    <i class="fas fa-arrow-right-to-bracket mr-2"></i> Sign In to Portal
                </button>
            </form>
        </div>

        <div class="text-center mt-6 text-2xs text-slate-500">
            <span>Need assistance? Contact support at <a href="mailto:support@joypurhost.com" class="text-orange-400 hover:underline">support@joypurhost.com</a></span>
        </div>
    </div>
</body>
</html>

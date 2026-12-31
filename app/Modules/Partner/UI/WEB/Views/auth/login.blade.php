<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In - {{ $branding->brandName ?? 'Partner Portal' }}</title>

    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --partner-primary: {{ $branding->primaryColor ?? '#2563eb' }};
            --partner-secondary: {{ $branding->secondaryColor ?? '#1e40af' }};
        }
    </style>
</head>
<body class="h-full flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 text-slate-100">
    <div class="max-w-md w-full space-y-8 bg-slate-900/90 border border-slate-800 p-8 rounded-2xl shadow-2xl backdrop-blur-md">
        <!-- Logo & Header -->
        <div class="text-center">
            @if(!empty($branding->logoUrl))
                <img src="{{ $branding->logoUrl }}" alt="{{ $branding->brandName }}" class="mx-auto h-12 w-auto max-w-[200px] object-contain mb-4">
            @else
                <div class="mx-auto w-14 h-14 rounded-2xl flex items-center justify-center text-white text-2xl font-black shadow-lg mb-4" style="background-color: var(--partner-primary)">
                    <i class="fas fa-handshake"></i>
                </div>
            @endif

            <h2 class="text-2xl font-black tracking-tight text-white">
                {{ $branding->brandName ?? $partner->name ?? 'Partner Control Plane' }}
            </h2>
            <p class="mt-1 text-xs text-slate-400 font-medium">
                {{ $branding->tagline ?? 'Sign in with your reseller staff credentials to manage client stores' }}
            </p>
        </div>

        @if(session('success'))
            <div class="bg-emerald-950/80 border border-emerald-800/60 text-emerald-300 px-4 py-3 rounded-xl text-xs flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-950/80 border border-rose-800/60 text-rose-300 px-4 py-3 rounded-xl text-xs flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-950/80 border border-rose-800/60 text-rose-300 px-4 py-3 rounded-xl text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <div class="flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle text-rose-400"></i>
                        <span>{{ $error }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <form class="mt-8 space-y-5" method="POST" action="{{ route('partner.login.post') }}">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5">Staff Email Address</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                        <i class="fas fa-envelope text-xs"></i>
                    </span>
                    <input id="email" name="email" type="email" autocomplete="email" required
                        value="{{ old('email') }}"
                        class="w-full pl-10 pr-3 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors"
                        placeholder="staff@partner.com">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                        <i class="fas fa-lock text-xs"></i>
                    </span>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                        class="w-full pl-10 pr-3 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors"
                        placeholder="••••••••">
                </div>
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-300">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-slate-950 border-slate-700 text-blue-600 focus:ring-blue-500 focus:ring-offset-slate-900">
                    <span>Remember me on this device</span>
                </label>
            </div>

            <div>
                <button type="submit"
                    class="w-full py-3 px-4 rounded-xl text-white font-bold text-sm shadow-lg hover:brightness-110 active:brightness-95 transition-all flex items-center justify-center gap-2 cursor-pointer"
                    style="background-color: var(--partner-primary)">
                    <i class="fas fa-arrow-right-to-bracket text-xs"></i>
                    <span>Sign In to Partner Portal</span>
                </button>
            </div>
        </form>

        <div class="text-center pt-4 border-t border-slate-800/80">
            <p class="text-[11px] text-slate-500">
                Authorized Personnel Only &bull; Central Control Plane &bull; MACCPRO ERP
            </p>
        </div>
    </div>
</body>
</html>

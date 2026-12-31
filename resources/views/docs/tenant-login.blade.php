<!DOCTYPE html>
<html lang="en">
<head>
    @php
        $brandName = config('app.name', 'Maccpro');
        $brandColor = config('app.brand_primary_color', '#f97316');
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tenant Documentation Login — {{ $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-orange-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl text-white text-xl shadow-lg mb-4" style="background: {{ $brandColor }};">
                <i class="fa-solid fa-store"></i>
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Tenant Documentation</h1>
            <p class="text-sm text-slate-500 mt-2">Sign in with your store account to access the tenant user guide.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="px-8 py-6 border-b border-slate-100 bg-slate-50/80">
                <h2 class="text-lg font-semibold text-slate-900">Tenant sign in</h2>
                <p class="text-sm text-slate-500 mt-1">Use the same credentials as your store login.</p>
            </div>

            <form method="POST" action="{{ route('docs.tenant.login.post') }}" class="p-8 space-y-5">
                @csrf

                @if(session('status'))
                    <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-3">
                        {{ session('status') }}
                    </div>
                @endif

                <div>
                    <label for="tenant" class="block text-sm font-medium text-slate-700 mb-1.5">Store / tenant</label>
                    <input type="text" name="tenant" id="tenant" value="{{ old('tenant') }}" required autofocus
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-200 @error('tenant') border-red-500 @enderror"
                        placeholder="demo or demo.localhost">
                    <p class="mt-1.5 text-xs text-slate-500">Your tenant ID or store domain (e.g. <code class="text-slate-600">demo.localhost</code>).</p>
                    @error('tenant')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email address</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-200 @error('email') border-red-500 @enderror"
                        placeholder="you@store.com">
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                    <input type="password" name="password" id="password" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-200 @error('password') border-red-500 @enderror"
                        placeholder="••••••••">
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold text-white shadow-md transition hover:opacity-95"
                    style="background: {{ $brandColor }};">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Access tenant guide
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">
            Tenant documentation only — administrator guides require a separate login.
        </p>
    </div>
</body>
</html>

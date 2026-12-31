@extends('layouts.super-admin')

@section('title', 'Two-Factor Authentication')
@section('subtitle', 'Secure super-admin account with 2FA')

@section('content')
<div class="max-w-3xl space-y-6">
    @if(session('recovery_codes'))
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-6">
            <h3 class="text-sm font-semibold text-amber-900 mb-2"><i class="fas fa-key mr-1"></i> Save recovery codes</h3>
            <p class="text-xs text-amber-800 mb-4">Use these one-time codes if you lose your authenticator device.</p>
            <div class="font-mono text-sm bg-white p-4 rounded-lg border border-amber-200 grid grid-cols-2 gap-2">
                @foreach(session('recovery_codes') as $code)
                    <code class="text-amber-900">{{ $code }}</code>
                @endforeach
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($enabled)
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-green-50 to-emerald-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-check-circle text-green-500"></i> Two-factor authentication is enabled
                </h2>
            </div>
            <div class="p-6 space-y-5">
                <form action="{{ route('super-admin.settings.two-factor.regenerate') }}" method="POST" class="space-y-3">
                    @csrf
                    <label class="block text-sm font-medium text-gray-700">Confirm password to regenerate recovery codes</label>
                    <input type="password" name="password" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500 sm:text-sm">
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-orange-600 hover:bg-orange-700">
                        <i class="fas fa-sync-alt mr-1"></i> Regenerate recovery codes
                    </button>
                </form>

                <hr class="border-gray-200">

                <form action="{{ route('super-admin.settings.two-factor.disable') }}" method="POST" class="space-y-3">
                    @csrf
                    <label class="block text-sm font-medium text-gray-700">Confirm password to disable 2FA</label>
                    <input type="password" name="password" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500 sm:text-sm">
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                        <i class="fas fa-times mr-1"></i> Disable two-factor authentication
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-cyan-50 to-blue-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-mobile-alt text-cyan-500"></i> Enable two-factor authentication
                </h2>
                <p class="text-sm text-gray-500 mt-1">Scan a QR code with Google Authenticator/Authy and verify.</p>
            </div>
            <div class="p-6">
                <div id="setup-step-1">
                    <form id="setup-form" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm password</label>
                            <input type="password" name="password" required
                                   class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500 sm:text-sm">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-cyan-600 hover:bg-cyan-700">
                            <i class="fas fa-qrcode mr-1"></i> Start setup
                        </button>
                    </form>
                </div>

                <div id="setup-step-2" class="hidden">
                    <p class="text-sm text-gray-600 mb-4">Scan this QR code with your authenticator app:</p>
                    <div id="qr-container" class="mb-5 p-4 bg-white rounded-lg border border-gray-200 inline-block"></div>
                    <p class="text-xs text-gray-500 mb-4">Manual key: <code id="secret-key" class="bg-gray-100 px-2 py-1 rounded"></code></p>
                    <form action="{{ route('super-admin.settings.two-factor.confirm') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Enter 6-digit code</label>
                            <input type="text" name="code" maxlength="6" pattern="[0-9]{6}" required
                                   class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500 sm:text-sm font-mono text-lg tracking-widest"
                                   placeholder="000000">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                            <i class="fas fa-check mr-1"></i> Verify and enable
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div>
        <a href="{{ route('super-admin.settings') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to Settings
        </a>
    </div>
</div>

@if(!$enabled)
<script>
document.getElementById('setup-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Generating...';
    try {
        const formData = new FormData(this);
        const res = await fetch('{{ route("super-admin.settings.two-factor.setup") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const data = await res.json();
        if (res.ok) {
            document.getElementById('qr-container').innerHTML = data.qr_code_svg;
            document.getElementById('secret-key').textContent = data.secret;
            document.getElementById('setup-step-1').classList.add('hidden');
            document.getElementById('setup-step-2').classList.remove('hidden');
        } else {
            const err = data.errors?.password?.[0] || data.message || 'Something went wrong';
            alert(err);
        }
    } catch (err) {
        alert('Something went wrong. Please try again.');
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-qrcode mr-1"></i> Start setup';
});
</script>
@endif
@endsection


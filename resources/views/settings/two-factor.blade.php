@extends('layouts.app')

@section('title', 'Two-Factor Authentication')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-shield-alt text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Two-Factor Authentication</h1>
                <p class="text-sm text-gray-600 mt-1">Add an extra layer of security to your account</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-lg flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg flex items-center">
            <i class="fas fa-exclamation-circle text-red-500 mr-2"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('recovery_codes'))
        <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-6">
            <h3 class="text-sm font-semibold text-amber-900 mb-2"><i class="fas fa-key mr-1"></i> Save these recovery codes</h3>
            <p class="text-xs text-amber-800 mb-4">Store these codes in a secure place. You can use them to access your account if you lose your authenticator device.</p>
            <div class="font-mono text-sm bg-white p-4 rounded-lg border border-amber-200 grid grid-cols-2 gap-2">
                @foreach(session('recovery_codes') as $code)
                    <code class="text-amber-900">{{ $code }}</code>
                @endforeach
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($enabled)
        {{-- 2FA Enabled - Show disable option --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 bg-gradient-to-r from-green-50 to-emerald-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-check-circle text-green-500"></i>
                    Two-factor authentication is enabled
                </h2>
                <p class="text-sm text-gray-500 mt-1">Your account is protected with an authenticator app</p>
            </div>
            <div class="p-6 space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Regenerate recovery codes</h3>
                        <p class="text-xs text-gray-500">Generate new recovery codes (old ones will stop working)</p>
                    </div>
                    <button type="button" id="btn-regenerate-toggle" class="text-sm text-orange-600 hover:text-orange-700 font-medium">
                        Regenerate codes
                    </button>
                </div>
                <form id="regenerate-form" action="{{ route('settings.two-factor.regenerate') }}" method="POST" class="hidden">
                    @csrf
                    <div class="mb-4">
                        <label for="regenerate_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm your password</label>
                        <input type="password" name="password" id="regenerate_password" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <button type="button" id="btn-regenerate-submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-orange-600 hover:bg-orange-700">Regenerate</button>
                </form>

                <hr class="border-gray-200">

                <form id="disable-2fa-form" action="{{ route('settings.two-factor.disable') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="disable_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm your password to disable 2FA</label>
                        <input type="password" name="password" id="disable_password" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <button type="button" id="btn-disable-2fa" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                        <i class="fas fa-times mr-1"></i> Disable two-factor authentication
                    </button>
                </form>
            </div>
        </div>
    @else
        {{-- 2FA Disabled - Show setup --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50 to-purple-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-mobile-alt text-indigo-500"></i>
                    Enable two-factor authentication
                </h2>
                <p class="text-sm text-gray-500 mt-1">Use an authenticator app (Google Authenticator, Authy, etc.) to generate codes</p>
            </div>
            <div class="p-6">
                <div id="setup-step-1">
                    <form id="setup-form" class="space-y-4">
                        @csrf
                        <div>
                            <label for="setup_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm your password</label>
                            <input type="password" name="password" id="setup_password" required
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">
                            <i class="fas fa-qrcode mr-1"></i> Start setup
                        </button>
                    </form>
                </div>
                <div id="setup-step-2" class="hidden">
                    <p class="text-sm text-gray-600 mb-4">Scan this QR code with your authenticator app:</p>
                    <div id="qr-container" class="mb-6 p-4 bg-white rounded-lg border border-gray-200 inline-block"></div>
                    <p class="text-xs text-gray-500 mb-4">Or enter this key manually: <code id="secret-key" class="bg-gray-100 px-2 py-1 rounded"></code></p>
                    <form action="{{ route('settings.two-factor.confirm') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Enter the 6-digit code from your app</label>
                            <input type="text" name="code" id="code" maxlength="6" pattern="[0-9]{6}" required
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm font-mono text-lg tracking-widest"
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

    <div class="flex justify-end">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to Settings
        </a>
    </div>
</div>

{{-- Confirmation modals --}}
@if($enabled)
<div id="regenerateModal" class="fixed inset-0 z-50 hidden" aria-labelledby="regenerate-modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" id="regenerateModalBackdrop"></div>
    <div class="fixed inset-0 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center">
                            <i class="fas fa-key text-amber-600 text-xl"></i>
                        </div>
                        <h3 id="regenerate-modal-title" class="text-lg font-bold text-gray-900">Regenerate recovery codes?</h3>
                    </div>
                </div>
                <div class="px-6 pb-2">
                    <p class="text-sm text-gray-600">Your existing recovery codes will stop working. You will get new codes to save. Continue?</p>
                </div>
                <div class="px-6 py-4 bg-gray-50 flex gap-3 justify-end rounded-b-2xl">
                    <button type="button" id="regenerateModalCancel" class="px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 font-medium hover:bg-gray-50 transition-colors">Cancel</button>
                    <button type="button" id="regenerateModalConfirm" class="px-4 py-2.5 rounded-lg font-medium text-white bg-orange-600 hover:bg-orange-700 transition-colors">
                        <i class="fas fa-sync-alt mr-1"></i> Yes, regenerate
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="disable2faModal" class="fixed inset-0 z-50 hidden" aria-labelledby="disable2fa-modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" id="disable2faModalBackdrop"></div>
    <div class="fixed inset-0 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                            <i class="fas fa-shield-alt text-red-600 text-xl"></i>
                        </div>
                        <h3 id="disable2fa-modal-title" class="text-lg font-bold text-gray-900">Disable two-factor authentication?</h3>
                    </div>
                </div>
                <div class="px-6 pb-2">
                    <p class="text-sm text-gray-600">Your account will be less secure. You can re-enable 2FA anytime from Settings. Are you sure you want to continue?</p>
                </div>
                <div class="px-6 py-4 bg-gray-50 flex gap-3 justify-end rounded-b-2xl">
                    <button type="button" id="disable2faModalCancel" class="px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 font-medium hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="button" id="disable2faModalConfirm" class="px-4 py-2.5 rounded-lg font-medium text-white bg-red-600 hover:bg-red-700 transition-colors">
                        <i class="fas fa-times mr-1"></i> Yes, disable 2FA
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function() {
    // Regenerate codes: toggle form + confirmation modal
    const regForm = document.getElementById('regenerate-form');
    const regToggle = document.getElementById('btn-regenerate-toggle');
    const regSubmit = document.getElementById('btn-regenerate-submit');
    const regModal = document.getElementById('regenerateModal');
    const regBackdrop = document.getElementById('regenerateModalBackdrop');
    const regCancel = document.getElementById('regenerateModalCancel');
    const regConfirm = document.getElementById('regenerateModalConfirm');

    regToggle.addEventListener('click', function() { regForm.classList.toggle('hidden'); });

    regSubmit.addEventListener('click', function() {
        const pwd = document.getElementById('regenerate_password').value;
        if (!pwd) { document.getElementById('regenerate_password').focus(); return; }
        regModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    });

    function closeRegenerate() {
        regModal.classList.add('hidden');
        document.body.style.overflow = '';
    }
    regConfirm.addEventListener('click', function() { closeRegenerate(); regForm.submit(); });
    regCancel.addEventListener('click', closeRegenerate);
    regBackdrop.addEventListener('click', closeRegenerate);

    // Disable 2FA
    const form = document.getElementById('disable-2fa-form');
    const btn = document.getElementById('btn-disable-2fa');
    const modal = document.getElementById('disable2faModal');
    const backdrop = document.getElementById('disable2faModalBackdrop');
    const cancelBtn = document.getElementById('disable2faModalCancel');
    const confirmBtn = document.getElementById('disable2faModalConfirm');

    function closeModal() {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    btn.addEventListener('click', function() {
        const pwd = document.getElementById('disable_password').value;
        if (!pwd) {
            document.getElementById('disable_password').focus();
            return;
        }
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    });

    confirmBtn.addEventListener('click', function() {
        closeModal();
        form.submit();
    });

    cancelBtn.addEventListener('click', closeModal);
    backdrop.addEventListener('click', closeModal);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (!modal.classList.contains('hidden')) closeModal();
            if (!regModal.classList.contains('hidden')) closeRegenerate();
        }
    });
})();
</script>
@endif

@if(!$enabled)
<script>
document.getElementById('setup-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Generating...';
    try {
        const formData = new FormData(this);
        const res = await fetch('{{ route("settings.two-factor.setup") }}', {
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

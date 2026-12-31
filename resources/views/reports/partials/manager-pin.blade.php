<!-- Manager PIN Verification Modal -->
<div id="pinModal" style="display: none;" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 border-2 border-gray-600">
        <div class="bg-orange-500 text-white px-4 py-3 rounded-t-lg flex items-center justify-between">
            <h3 class="text-lg font-bold">Enter Manager PIN</h3>
            <button type="button" onclick="closePinModal()" class="text-white hover:text-gray-200 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6">
            <p class="text-sm text-gray-700 mb-4">Enter your manager PIN to view revenue, cost, and profit amounts.</p>
            <form id="pinForm" onsubmit="verifyPin(event)">
                <div class="mb-4">
                    <label for="pinInput" class="block text-sm font-medium text-gray-700 mb-2">PIN</label>
                    <input type="password" id="pinInput" name="pin" maxlength="8" minlength="4" required
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                        placeholder="Enter 4-8 digit PIN"
                        autofocus>
                </div>
                <div id="pinError" class="mb-4 text-sm text-red-600 hidden"></div>
                <div class="flex space-x-3 justify-end">
                    <button type="button" onclick="closePinModal()"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-2 text-sm font-medium text-white bg-orange-600 border border-transparent rounded-md hover:bg-orange-700">
                        Verify
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showPinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinInput = document.getElementById('pinInput');
    if (!pinModal) return;
    pinModal.style.display = 'flex';
    if (pinInput) pinInput.focus();
}

function closePinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinForm = document.getElementById('pinForm');
    const pinError = document.getElementById('pinError');
    if (!pinModal) return;
    pinModal.style.display = 'none';
    if (pinForm) pinForm.reset();
    if (pinError) {
        pinError.classList.add('hidden');
        pinError.textContent = '';
    }
}

let autoLockTimer = null;

function lockAllFinancialNumbers() {
    document.querySelectorAll('.pin-protected-amount').forEach(function(element) {
        const original = element.dataset.originalText || element.textContent.trim();
        element.dataset.originalText = original;
        element.textContent = element.dataset.maskText || '******';
        element.classList.add('blur-sm', 'select-none');
        element.classList.remove('pin-protected-amount');

        const parent = element.parentElement;
        if (parent && !parent.querySelector('button[onclick="showPinModal()"]')) {
            const lockBtn = document.createElement('button');
            lockBtn.type = 'button';
            lockBtn.onclick = showPinModal;
            lockBtn.className = 'ml-1 text-gray-500 hover:text-gray-700 text-xs';
            lockBtn.title = 'Enter manager PIN to view';
            lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
            parent.appendChild(lockBtn);
        }
    });
}

function startAutoLockTimer() {
    var lockTimeoutMs = {{ ($managerPinLockTimeoutSeconds ?? 15) > 0 ? ($managerPinLockTimeoutSeconds ?? 15) * 1000 : 0 }};
    if (lockTimeoutMs <= 0) return;
    if (autoLockTimer) clearTimeout(autoLockTimer);
    autoLockTimer = setTimeout(function() {
        lockAllFinancialNumbers();
        autoLockTimer = null;
        if (typeof window.onManagerPinLocked === 'function') {
            window.onManagerPinLocked();
        }
    }, lockTimeoutMs);
}

async function verifyPin(event) {
    event.preventDefault();
    const pin = document.getElementById('pinInput').value;
    const errorDiv = document.getElementById('pinError');
    if (!pin || pin.length < 4) {
        errorDiv.textContent = 'PIN must be at least 4 digits';
        errorDiv.classList.remove('hidden');
        return;
    }
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('{{ route('dashboard.verify-pin') }}', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: JSON.stringify({ pin: pin })
        });
        const result = await response.json();
        if (response.ok && result.success) {
            closePinModal();
            if (typeof window.onManagerPinVerified === 'function') {
                window.onManagerPinVerified();
            } else {
                window.location.reload();
            }
        } else {
            errorDiv.textContent = result.message || 'Invalid PIN';
            errorDiv.classList.remove('hidden');
            document.getElementById('pinInput').value = '';
            document.getElementById('pinInput').focus();
        }
    } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
    }
}

@if($pinVerified ?? false)
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startAutoLockTimer);
} else {
    startAutoLockTimer();
}
@endif

document.addEventListener('keydown', function(e) {
    const pinModal = document.getElementById('pinModal');
    if (e.key === 'Escape' && pinModal && pinModal.style.display !== 'none') {
        closePinModal();
    }
});

const pinModalElement = document.getElementById('pinModal');
if (pinModalElement) {
    pinModalElement.addEventListener('click', function(e) {
        if (e.target === this) closePinModal();
    });
}
</script>

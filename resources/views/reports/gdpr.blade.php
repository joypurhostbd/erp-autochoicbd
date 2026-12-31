@extends('layouts.app')

@section('title', 'GDPR Data Portability & Erasure')

@section('content')
<div class="max-w-5xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-slate-600 font-medium">Compliance</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">GDPR Tools</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-user-shield text-slate-700 mr-3"></i>
                GDPR Data Portability & Erasure
            </h1>
            <p class="text-sm text-gray-600 mt-1">Official Subject Access Request (SAR) exports and PIN-protected Right to Erasure anonymization.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-5 py-4 rounded-xl flex items-center shadow-sm">
            <i class="fas fa-check-circle text-emerald-500 mr-3 text-lg"></i>
            <p class="font-medium text-sm">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 bg-rose-50 border-l-4 border-rose-500 text-rose-800 px-5 py-4 rounded-xl flex items-center shadow-sm">
            <i class="fas fa-exclamation-circle text-rose-500 mr-3 text-lg"></i>
            <p class="font-medium text-sm">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Information Card -->
    <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-2xl p-6 text-white shadow-md mb-6">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-shield-alt text-2xl text-slate-200"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold mb-1 text-white">GDPR Compliance Architecture</h3>
                <p class="text-xs text-slate-300 leading-relaxed mb-3">
                    Under GDPR and international privacy frameworks, individuals have the <strong>Right to Data Portability (Access)</strong> and the <strong>Right to Erasure (Anonymization)</strong>.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                        <strong class="text-emerald-300 block mb-0.5"><i class="fas fa-file-download mr-1"></i>SAR Data Export (PDF & JSON)</strong>
                        Generates a comprehensive dossier of the customer's personal data, sales history, store credit, and communication records.
                    </div>
                    <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                        <strong class="text-rose-300 block mb-0.5"><i class="fas fa-user-slash mr-1"></i>PIN-Protected Anonymization</strong>
                        Irreversibly scrubs all PII while preserving anonymized transaction ledgers required for tax and audit compliance.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <h2 class="text-base font-bold text-gray-900 mb-3">Select Customer Subject</h2>
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <i class="fas fa-search text-gray-400"></i>
            </div>
            <input type="text" id="customerSearch" placeholder="Type customer name, email, or phone number (min 2 characters)..." autocomplete="off"
                class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-300 focus:border-slate-500 focus:ring-slate-500 text-sm shadow-sm">
            <div id="searchResults" class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-xl max-h-64 overflow-auto hidden"></div>
        </div>
    </div>

    <!-- Selected Customer Actions -->
    <div id="selectedCustomerCard" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hidden">
        <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Subject Profile Selected</h2>
            <button type="button" id="btnClear" class="text-xs text-gray-500 hover:text-gray-700 font-semibold">
                <i class="fas fa-times mr-1"></i>Clear Selection
            </button>
        </div>
        <div id="selectedCustomerInfo" class="mb-6 p-4 bg-slate-50 rounded-xl"></div>
        <div class="flex flex-wrap gap-3">
            <a id="btnExportPdf" href="#" class="inline-flex items-center px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export Official SAR Dossier (PDF)
            </a>
            <a id="btnExportJson" href="#" class="inline-flex items-center px-5 py-2.5 bg-slate-700 hover:bg-slate-800 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                <i class="fas fa-file-code mr-2"></i>Export Raw Data (JSON)
            </a>
            <a id="btnDelete" href="#" class="inline-flex items-center px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                <i class="fas fa-user-minus mr-2"></i>Anonymize PII (Right to Erasure)
            </a>
        </div>
    </div>
</div>

<script>
(function() {
    const searchUrl = '{{ route("reports.gdpr.search") }}';
    const exportJsonBaseUrl = '{{ route("reports.gdpr.export", ["customer" => 0]) }}'.replace(/\/0$/, '/');
    const exportPdfBaseUrl = '{{ route("reports.gdpr.export-pdf", ["customer" => 0]) }}'.replace(/\/0$/, '/');
    const deleteBaseUrl = '{{ route("reports.gdpr.prepare-delete", ["customer" => 0]) }}'.replace(/\/0$/, '/');

    let selectedCustomer = null;
    let debounceTimer;

    const searchInput = document.getElementById('customerSearch');
    const searchResults = document.getElementById('searchResults');
    const selectedCard = document.getElementById('selectedCustomerCard');
    const selectedInfo = document.getElementById('selectedCustomerInfo');
    const btnExportJson = document.getElementById('btnExportJson');
    const btnExportPdf = document.getElementById('btnExportPdf');
    const btnDelete = document.getElementById('btnDelete');
    const btnClear = document.getElementById('btnClear');

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    searchInput.addEventListener('input', function() {
        const q = this.value.trim();
        clearTimeout(debounceTimer);
        if (q.length < 2) {
            searchResults.classList.add('hidden');
            searchResults.innerHTML = '';
            return;
        }
        debounceTimer = setTimeout(() => {
            fetch(searchUrl + '?search=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (!data.customers || data.customers.length === 0) {
                    searchResults.innerHTML = '<div class="px-4 py-3 text-gray-500 text-sm">No matching customers found</div>';
                } else {
                    searchResults.innerHTML = data.customers.map(c => `
                        <div class="px-4 py-3 hover:bg-slate-50 cursor-pointer border-b border-gray-100 last:border-0" data-id="${c.id}" data-name="${escapeHtml(c.name)}" data-email="${escapeHtml(c.email || '')}" data-phone="${escapeHtml(c.phone || '')}">
                            <div class="font-bold text-gray-900 text-sm">${escapeHtml(c.name)}</div>
                            <div class="text-xs text-gray-500">${escapeHtml(c.email || 'No email')} | ${escapeHtml(c.phone || 'No phone')}</div>
                        </div>
                    `).join('');
                }
                searchResults.classList.remove('hidden');
            });
        }, 300);
    });

    searchResults.addEventListener('click', function(e) {
        const row = e.target.closest('[data-id]');
        if (!row) return;
        selectedCustomer = {
            id: row.dataset.id,
            name: row.dataset.name,
            email: row.dataset.email,
            phone: row.dataset.phone
        };
        searchInput.value = selectedCustomer.name;
        searchResults.classList.add('hidden');

        selectedInfo.innerHTML = `
            <div class="font-extrabold text-gray-900 text-base mb-1">${escapeHtml(selectedCustomer.name)}</div>
            <div class="text-xs text-gray-600 font-mono">ID: ${selectedCustomer.id} | Email: ${escapeHtml(selectedCustomer.email || 'N/A')} | Phone: ${escapeHtml(selectedCustomer.phone || 'N/A')}</div>
        `;
        btnExportJson.href = exportJsonBaseUrl + selectedCustomer.id;
        btnExportPdf.href = exportPdfBaseUrl + selectedCustomer.id;
        btnDelete.href = deleteBaseUrl + selectedCustomer.id;
        selectedCard.classList.remove('hidden');
    });

    btnClear.addEventListener('click', function() {
        selectedCustomer = null;
        searchInput.value = '';
        selectedCard.classList.add('hidden');
    });
})();
</script>
@endsection

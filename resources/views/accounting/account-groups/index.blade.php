@extends('layouts.app')

@section('title', 'Chart of Accounts - Account Groups')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Chart of Accounts</h1>
                <p class="text-sm text-gray-600 mt-1">Manage account groups, hierarchy structure and ledger classification</p>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('ledger-accounts.create') }}" class="inline-flex items-center px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                    <i class="fas fa-book mr-2"></i>New Ledger Account
                </a>
                <a href="{{ route('account-groups.create') }}" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                    <i class="fas fa-plus mr-2"></i>New Group
                </a>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages (Solid Enterprise Alerts) -->
    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-500 text-emerald-900 px-6 py-4 rounded-lg shadow-sm flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-emerald-600 text-lg"></i>
                <p class="font-medium text-sm">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-emerald-700 hover:text-emerald-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-red-50 border border-red-200 border-l-4 border-l-red-500 text-red-900 px-6 py-4 rounded-lg shadow-sm flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-red-600 text-lg"></i>
                <p class="font-medium text-sm">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-red-700 hover:text-red-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Wallet & Liquidity KPI Section -->
    @if(isset($walletKpi))
        @include('accounting.account-groups.partials.wallet-kpi-section', ['walletKpi' => $walletKpi])
    @endif

    <!-- Statistics Cards (Solid Flat Style) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm p-4.5 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Groups</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total'] }}</p>
                </div>
                <div class="w-11 h-11 bg-blue-50 text-blue-700 border border-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-folder text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4.5 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Active</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['active'] }}</p>
                </div>
                <div class="w-11 h-11 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4.5 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Inactive</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ $stats['inactive'] }}</p>
                </div>
                <div class="w-11 h-11 bg-red-50 text-red-700 border border-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-times-circle text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4.5 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">System Groups</p>
                    <p class="text-2xl font-bold text-purple-600 mt-1">{{ $stats['system'] }}</p>
                </div>
                <div class="w-11 h-11 bg-purple-50 text-purple-700 border border-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-shield-alt text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4.5 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">With Accounts</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['with_accounts'] }}</p>
                </div>
                <div class="w-11 h-11 bg-amber-50 text-amber-700 border border-amber-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-book text-lg"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-6 border border-gray-200">
        <form method="GET" action="{{ route('account-groups.index') }}" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-medium text-gray-700 mb-1">Search</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, code, or description..." class="w-full pl-10 pr-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 shadow-sm">
                    <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 text-sm"></i>
                </div>
            </div>
            
            <div class="min-w-[160px]">
                <label class="block text-xs font-medium text-gray-700 mb-1">Account Type</label>
                <select name="type" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 shadow-sm">
                    <option value="">All Types</option>
                    <option value="asset" {{ request('type') == 'asset' ? 'selected' : '' }}>Assets</option>
                    <option value="liability" {{ request('type') == 'liability' ? 'selected' : '' }}>Liabilities</option>
                    <option value="equity" {{ request('type') == 'equity' ? 'selected' : '' }}>Equity</option>
                    <option value="income" {{ request('type') == 'income' ? 'selected' : '' }}>Income</option>
                    <option value="expense" {{ request('type') == 'expense' ? 'selected' : '' }}>Expenses</option>
                </select>
            </div>
            
            <div class="min-w-[140px]">
                <label class="block text-xs font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 shadow-sm">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 text-sm font-medium shadow-sm transition-colors">
                    <i class="fas fa-filter mr-1.5"></i>Filter
                </button>
                <a href="{{ route('account-groups.index') }}" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium shadow-sm transition-colors">
                    <i class="fas fa-redo mr-1.5"></i>Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Account Groups by Type (Solid Accordion Headers) -->
    <div class="space-y-6">
        @php
            $typeConfig = [
                'asset' => [
                    'label' => 'Assets', 
                    'icon' => 'fa-wallet', 
                    'badge_bg' => 'bg-blue-50', 
                    'badge_text' => 'text-blue-700', 
                    'header_bg' => 'bg-blue-50/60', 
                    'border' => 'border-blue-200'
                ],
                'liability' => [
                    'label' => 'Liabilities', 
                    'icon' => 'fa-file-invoice-dollar', 
                    'badge_bg' => 'bg-rose-50', 
                    'badge_text' => 'text-rose-700', 
                    'header_bg' => 'bg-rose-50/60', 
                    'border' => 'border-rose-200'
                ],
                'equity' => [
                    'label' => 'Equity', 
                    'icon' => 'fa-chart-line', 
                    'badge_bg' => 'bg-emerald-50', 
                    'badge_text' => 'text-emerald-700', 
                    'header_bg' => 'bg-emerald-50/60', 
                    'border' => 'border-emerald-200'
                ],
                'income' => [
                    'label' => 'Income', 
                    'icon' => 'fa-arrow-up', 
                    'badge_bg' => 'bg-purple-50', 
                    'badge_text' => 'text-purple-700', 
                    'header_bg' => 'bg-purple-50/60', 
                    'border' => 'border-purple-200'
                ],
                'expense' => [
                    'label' => 'Expenses', 
                    'icon' => 'fa-arrow-down', 
                    'badge_bg' => 'bg-amber-50', 
                    'badge_text' => 'text-amber-700', 
                    'header_bg' => 'bg-amber-50/60', 
                    'border' => 'border-amber-200'
                ],
            ];
        @endphp
        
        @foreach($typeConfig as $type => $config)
            @php
                $typeGroups = $groups->get($type, collect());
            @endphp
            
            @if($typeGroups->count() > 0)
                <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-200">
                    <div class="px-6 py-4 {{ $config['header_bg'] }} {{ $config['border'] }} border-b">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 {{ $config['badge_bg'] }} {{ $config['badge_text'] }} border {{ $config['border'] }} rounded-lg flex items-center justify-center">
                                    <i class="fas {{ $config['icon'] }} text-lg"></i>
                                </div>
                                <div>
                                    <h2 class="text-lg font-bold text-gray-900">{{ $config['label'] }}</h2>
                                    <p class="text-xs text-gray-500">{{ $typeGroups->count() }} group(s) in this class</p>
                                </div>
                            </div>
                            <button onclick="toggleSection('{{ $type }}')" class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-gray-50 transition-colors">
                                <i class="fas fa-chevron-down text-sm" id="icon-{{ $type }}"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div id="section-{{ $type }}" class="p-6">
                        <div class="space-y-4">
                            @foreach($typeGroups->whereNull('parent_id') as $group)
                                @include('accounting.account-groups.partials.group-card', ['group' => $group, 'level' => 0])
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
        
        @if($groups->isEmpty())
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-500 mx-auto flex items-center justify-center mb-4">
                    <i class="fas fa-folder-open text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Account Groups Found</h3>
                <p class="text-sm text-gray-500 max-w-sm mx-auto mb-6">Get started by creating your first account group to structure your Chart of Accounts.</p>
                <a href="{{ route('account-groups.create') }}" class="inline-flex items-center px-5 py-2.5 bg-orange-600 text-white rounded-lg hover:bg-orange-700 font-medium text-sm shadow-sm transition-colors">
                    <i class="fas fa-plus mr-2"></i>Create Account Group
                </a>
            </div>
        @endif
    </div>
</div>

<script>
function toggleSection(type) {
    const section = document.getElementById('section-' + type);
    const icon = document.getElementById('icon-' + type);
    
    if (section.classList.contains('hidden')) {
        section.classList.remove('hidden');
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
    } else {
        section.classList.add('hidden');
        icon.classList.remove('fa-chevron-up');
        icon.classList.add('fa-chevron-down');
    }
}

function toggleStatus(groupId) {
    if (confirm('Are you sure you want to toggle the status of this account group?')) {
        const form = document.getElementById('toggle-form-' + groupId);
        form.submit();
    }
}
</script>
@endsection


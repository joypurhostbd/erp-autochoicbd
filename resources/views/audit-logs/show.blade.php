@extends('layouts.app')

@section('title', 'Audit Log #' . $auditLog->id)

@section('content')
<div class="max-w-6xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-3.5">
            <a href="{{ route('audit-logs.index') }}" class="flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors shadow-sm">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-r from-slate-700 via-slate-800 to-slate-900 flex items-center justify-center shadow-lg shadow-slate-900/20">
                <i class="fas fa-fingerprint text-white text-xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Audit Record #{{ $auditLog->id }}</h1>
                    @php
                        $statusBadge = match($auditLog->status) {
                            'success' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'error' => 'bg-rose-100 text-rose-800 border-rose-200',
                            default => 'bg-amber-100 text-amber-800 border-amber-200',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                        {{ ucfirst($auditLog->status) }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5 font-mono">Captured on {{ $auditLog->created_at?->format('F j, Y \a\t h:i:s A') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('audit-logs.index', ['user_id' => $auditLog->user_id]) }}" class="inline-flex items-center px-3 py-2 rounded-xl border border-gray-200 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                <i class="fas fa-user-filter mr-1.5 text-gray-400"></i> Actor's Logs
            </a>
            @if($auditLog->model_type)
            <a href="{{ route('audit-logs.index', ['model_type' => $auditLog->model_type]) }}" class="inline-flex items-center px-3 py-2 rounded-xl border border-gray-200 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                <i class="fas fa-cube mr-1.5 text-gray-400"></i> Model's Logs
            </a>
            @endif
            <a href="{{ route('audit-logs.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-900 text-xs font-semibold text-white hover:bg-slate-800 transition-colors shadow-sm">
                <i class="fas fa-list mr-1.5"></i> Back to Logs
            </a>
        </div>
    </div>

    {{-- Error Banner if applicable --}}
    @if($auditLog->status === 'error' && $auditLog->error_message)
    <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200 p-4 sm:p-5 flex items-start gap-3.5">
        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0 mt-0.5">
            <i class="fas fa-exclamation-triangle text-base"></i>
        </div>
        <div>
            <h3 class="text-sm font-bold text-rose-900">Recorded Failure Message</h3>
            <p class="text-sm text-rose-700 mt-1 font-mono break-all">{{ $auditLog->error_message }}</p>
        </div>
    </div>
    @endif

    {{-- Summary Cards --}}
    <div class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- When --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700 flex-shrink-0">
                <i class="fas fa-clock text-base"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Timestamp</p>
                <p class="text-sm font-bold text-gray-900 mt-0.5 truncate">{{ $auditLog->created_at?->format('M j, Y') }}</p>
                <p class="text-xs text-gray-500 font-mono">{{ $auditLog->created_at?->format('h:i:s A') }}</p>
            </div>
        </div>

        {{-- Who --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 flex-shrink-0">
                <i class="fas fa-user-shield text-base"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Actor</p>
                <p class="text-sm font-bold text-gray-900 mt-0.5 truncate">{{ $auditLog->user?->name ?? ($auditLog->user_id === 'system' ? 'System Process' : 'User #' . $auditLog->user_id) }}</p>
                <p class="text-xs text-gray-500 truncate font-mono">{{ $auditLog->user?->email ?? ($auditLog->user_type ?? 'N/A') }}</p>
            </div>
        </div>

        {{-- What --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-orange-50 flex items-center justify-center text-orange-600 flex-shrink-0">
                <i class="fas fa-bolt text-base"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Action Executed</p>
                <p class="text-sm font-bold text-gray-900 mt-0.5 truncate">{{ ucfirst(str_replace('_', ' ', $auditLog->action)) }}</p>
                <p class="text-xs text-gray-500 font-mono">{{ $auditLog->method ?? 'N/A' }}</p>
            </div>
        </div>

        {{-- Entity --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 flex-shrink-0">
                <i class="fas fa-cube text-base"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Target Entity</p>
                <p class="text-sm font-bold text-gray-900 mt-0.5 truncate">{{ $auditLog->model_type ? class_basename($auditLog->model_type) : 'Global / System' }}</p>
                <p class="text-xs text-gray-500 font-mono">{{ $auditLog->model_id ? '#' . $auditLog->model_id : 'N/A' }}</p>
            </div>
        </div>
    </div>

    {{-- Detailed Sections Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Activity Metadata --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-info-circle text-slate-500"></i> Activity Overview
                </h2>
                <span class="text-xs font-mono text-gray-400">Tenant: {{ $auditLog->tenant_id ?? tenant('id') }}</span>
            </div>
            <div class="p-6 space-y-4 text-sm">
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Description</span>
                    <p class="text-gray-900 bg-gray-50 p-3 rounded-xl border border-gray-100 font-medium">{{ $auditLog->description ?? 'No description provided.' }}</p>
                </div>

                @if($auditLog->model_name)
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Entity Identifier / Name</span>
                    <p class="text-gray-900 font-mono bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">{{ $auditLog->model_name }}</p>
                </div>
                @endif

                @if($auditLog->model_type)
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Fully Qualified Class Name</span>
                    <p class="text-gray-600 font-mono text-xs bg-gray-50 px-3 py-2 rounded-xl border border-gray-100 break-all">{{ $auditLog->model_type }}</p>
                </div>
                @endif

                @if($auditLog->route)
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Route Name</span>
                    <p class="text-gray-700 font-mono text-xs bg-gray-50 px-3 py-2 rounded-xl border border-gray-100 break-all">{{ $auditLog->route }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Client & Request Context --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-network-wired text-slate-500"></i> Network &amp; Client Telemetry
                </h2>
                <span class="text-xs font-mono text-gray-400">{{ $auditLog->method ?? 'GET' }}</span>
            </div>
            <div class="p-6 space-y-4 text-sm">
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Origin IP Address</span>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-gray-900 bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">{{ $auditLog->ip_address ?? 'Not recorded' }}</span>
                        @if($auditLog->ip_address && $auditLog->ip_address === '127.0.0.1')
                            <span class="text-xs px-2 py-1 rounded-lg bg-gray-100 text-gray-600 font-mono">localhost</span>
                        @endif
                    </div>
                </div>

                @if($auditLog->user_agent)
                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">User Agent (Client Software)</span>
                    <p class="text-xs text-gray-600 font-mono bg-gray-50 p-3 rounded-xl border border-gray-100 break-all leading-relaxed">{{ $auditLog->user_agent }}</p>
                </div>
                @endif

                <div>
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">User Record Link</span>
                    @if($auditLog->user)
                        <div class="flex items-center justify-between bg-gray-50 p-3 rounded-xl border border-gray-100">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $auditLog->user->name }}</p>
                                <p class="text-xs text-gray-500">{{ $auditLog->user->email }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold">User #{{ $auditLog->user->id }}</span>
                        </div>
                    @else
                        <p class="text-gray-400 italic bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">Unauthenticated or system background task</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Value Changes (Diff Table) --}}
    @if(!empty($auditLog->changes) && is_array($auditLog->changes))
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                <i class="fas fa-exchange-alt text-slate-500"></i> Field Modifications Diff
            </h2>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700">{{ count($auditLog->changes) }} field(s) changed</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider w-1/4">Field / Property</th>
                        <th class="px-6 py-3.5 text-xs font-bold text-rose-700 uppercase tracking-wider w-3/8">Previous Value (Before)</th>
                        <th class="px-6 py-3.5 text-xs font-bold text-emerald-700 uppercase tracking-wider w-3/8">New Value (After)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach($auditLog->changes as $field => $change)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-3.5 text-sm font-semibold text-gray-900">
                            {{ ucfirst(str_replace('_', ' ', (string)$field)) }}
                            <span class="block text-xs font-mono text-gray-400 font-normal mt-0.5">{{ $field }}</span>
                        </td>
                        <td class="px-6 py-3.5 text-sm">
                            <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-100 text-rose-900 font-mono text-xs break-all">
                                {{ is_array($change['old'] ?? null) ? json_encode($change['old'], JSON_UNESCAPED_UNICODE) : (is_bool($change['old'] ?? null) ? ($change['old'] ? 'true' : 'false') : ($change['old'] ?? 'null')) }}
                            </div>
                        </td>
                        <td class="px-6 py-3.5 text-sm">
                            <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-100 text-emerald-900 font-mono text-xs break-all">
                                {{ is_array($change['new'] ?? null) ? json_encode($change['new'], JSON_UNESCAPED_UNICODE) : (is_bool($change['new'] ?? null) ? ($change['new'] ? 'true' : 'false') : ($change['new'] ?? 'null')) }}
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Created Attributes or Deleted Snapshot --}}
    @if(empty($auditLog->changes) && !empty($auditLog->new_values) && is_array($auditLog->new_values))
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                <i class="fas fa-plus-circle text-emerald-600"></i> Initial Created Attributes
            </h2>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700">{{ count($auditLog->new_values) }} attributes</span>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($auditLog->new_values as $key => $val)
                <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-0.5">{{ ucfirst(str_replace('_', ' ', (string)$key)) }}</span>
                    <span class="text-xs font-mono text-gray-900 break-all">{{ is_array($val) ? json_encode($val) : (is_bool($val) ? ($val ? 'true' : 'false') : ($val ?? 'null')) }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    @if(empty($auditLog->changes) && !empty($auditLog->old_values) && is_array($auditLog->old_values) && empty($auditLog->new_values))
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                <i class="fas fa-trash-alt text-rose-600"></i> Deleted Record Snapshot
            </h2>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700">Archived on Delete</span>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($auditLog->old_values as $key => $val)
                <div class="p-3 rounded-xl bg-rose-50/40 border border-rose-100">
                    <span class="text-xs font-semibold text-rose-700 uppercase tracking-wider block mb-0.5">{{ ucfirst(str_replace('_', ' ', (string)$key)) }}</span>
                    <span class="text-xs font-mono text-gray-900 break-all">{{ is_array($val) ? json_encode($val) : (is_bool($val) ? ($val ? 'true' : 'false') : ($val ?? 'null')) }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Request Payload Raw JSON --}}
    @if(!empty($auditLog->request_data) && is_array($auditLog->request_data))
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6" x-data="{ copied: false }">
        <div class="px-6 py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                <i class="fas fa-code text-slate-500"></i> Sanitized HTTP Request Payload
            </h2>
            <button type="button" @click="navigator.clipboard.writeText(JSON.stringify({{ json_encode($auditLog->request_data) }}, null, 2)); copied = true; setTimeout(() => copied = false, 2000)" class="inline-flex items-center px-3 py-1 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                <i class="fas mr-1.5" :class="copied ? 'fa-check text-green-600' : 'fa-copy text-gray-400'"></i>
                <span x-text="copied ? 'Copied JSON' : 'Copy JSON'"></span>
            </button>
        </div>
        <div class="p-6">
            <pre class="bg-slate-900 text-slate-100 p-4 rounded-xl text-xs font-mono max-h-96 overflow-auto break-all whitespace-pre-wrap leading-relaxed shadow-inner">{{ json_encode($auditLog->request_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    </div>
    @endif
</div>
@endsection


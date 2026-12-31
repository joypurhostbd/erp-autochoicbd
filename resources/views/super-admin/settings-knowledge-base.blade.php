@extends('layouts.super-admin')

@section('title', 'Knowledge Base')
@section('subtitle', 'Documentation and quick admin guides')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-indigo-500 to-violet-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold mb-2">Knowledge Base / Documentation</h1>
                <p class="text-indigo-100">Panel shortcuts and operations pages. For full installation, database, and tenant guides, open <a href="{{ route('super-admin.documentation.index') }}" class="underline font-medium text-white">Documentation</a>.</p>
            </div>
            <div class="hidden md:flex h-14 w-14 items-center justify-center rounded-xl bg-white/20">
                <i class="fas fa-book-open text-2xl"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-xl border border-indigo-100 bg-white p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-indigo-500 font-semibold">Active Tenants</p>
            <p class="mt-2 text-3xl font-bold text-gray-900">{{ $quickStats['active_tenants'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-amber-500 font-semibold">Open Support Requests</p>
            <p class="mt-2 text-3xl font-bold text-gray-900">{{ $quickStats['open_support'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Maintenance Status</p>
            <p class="mt-2 text-lg font-semibold {{ ($quickStats['maintenance_mode'] ?? false) ? 'text-red-600' : 'text-green-600' }}">
                @if($quickStats['maintenance_mode'] ?? false)
                    Enabled
                @else
                    Operational
                @endif
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @foreach($sections as $section)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="h-10 w-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fas {{ $section['icon'] }}"></i>
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ $section['title'] }}</h2>
                </div>
                <div class="space-y-3">
                    @foreach($section['items'] as $item)
                        <a href="{{ route($item['route']) }}" class="block rounded-lg border border-gray-100 p-3 hover:border-indigo-200 hover:bg-indigo-50/50 transition-colors">
                            <p class="font-medium text-gray-900">{{ $item['label'] }}</p>
                            <p class="text-xs text-gray-600 mt-1">{{ $item['description'] }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-base font-semibold text-gray-900 mb-4">
            <i class="fas fa-map-signs text-blue-600 mr-2"></i>Tenant Management How-To Guides
        </h3>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach($tenantHowToGuides as $guide)
                <div class="rounded-lg border border-blue-100 bg-blue-50/30 p-4">
                    <div class="flex items-center justify-between gap-3 mb-2">
                        <p class="font-medium text-gray-900">{{ $guide['title'] }}</p>
                        <a href="{{ route($guide['route']) }}" class="text-xs font-semibold text-blue-700 hover:text-blue-800">
                            Open
                        </a>
                    </div>
                    <ol class="list-decimal list-inside space-y-1 text-sm text-gray-700">
                        @foreach($guide['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-base font-semibold text-gray-900 mb-4">
            <i class="fas fa-layer-group text-fuchsia-600 mr-2"></i>Plan & Module How-To Guides
        </h3>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach($planModuleGuides as $guide)
                <div class="rounded-lg border border-fuchsia-100 bg-fuchsia-50/30 p-4">
                    <div class="flex items-center justify-between gap-3 mb-2">
                        <p class="font-medium text-gray-900">{{ $guide['title'] }}</p>
                        <a href="{{ route($guide['route']) }}" class="text-xs font-semibold text-fuchsia-700 hover:text-fuchsia-800">
                            Open
                        </a>
                    </div>
                    <ol class="list-decimal list-inside space-y-1 text-sm text-gray-700">
                        @foreach($guide['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="text-base font-semibold text-gray-900 mb-4">
                <i class="fas fa-tasks text-indigo-600 mr-2"></i>Operations Runbooks
            </h3>
            <div class="space-y-4">
                @foreach($runbooks as $runbook)
                    <div class="rounded-lg border border-gray-100 p-4">
                        <p class="font-medium text-gray-900 mb-2">{{ $runbook['title'] }}</p>
                        <ol class="list-decimal list-inside space-y-1 text-sm text-gray-600">
                            @foreach($runbook['steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="text-base font-semibold text-gray-900 mb-4">
                <i class="fas fa-life-ring text-amber-600 mr-2"></i>Troubleshooting Guide
            </h3>
            <div class="space-y-3">
                @foreach($troubleshooting as $item)
                    <div class="rounded-lg border border-amber-100 bg-amber-50/40 p-4">
                        <p class="font-medium text-gray-900">{{ $item['problem'] }}</p>
                        <p class="text-sm text-gray-700 mt-1">{{ $item['action'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="text-base font-semibold text-gray-900 mb-4">
                <i class="fas fa-question-circle text-violet-600 mr-2"></i>Frequently Asked Questions
            </h3>
            <div class="space-y-3">
                @foreach($faq as $item)
                    <div class="rounded-lg border border-violet-100 bg-violet-50/30 p-4">
                        <p class="font-medium text-gray-900">{{ $item['q'] }}</p>
                        <p class="text-sm text-gray-700 mt-1">{{ $item['a'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="text-base font-semibold text-gray-900 mb-4">
                <i class="fas fa-terminal text-emerald-600 mr-2"></i>Command Reference
            </h3>
            <div class="space-y-3">
                @foreach($commandReference as $item)
                    <div class="rounded-lg border border-emerald-100 bg-emerald-50/30 p-4">
                        <p class="font-mono text-sm text-emerald-900">{{ $item['cmd'] }}</p>
                        <p class="text-sm text-gray-700 mt-1">{{ $item['use'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-base font-semibold text-gray-900 mb-4">
            <i class="fas fa-exclamation-triangle text-rose-600 mr-2"></i>Incident Priority Matrix
        </h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-600 border-b border-gray-200">
                        <th class="py-2 pr-4 font-semibold">Priority</th>
                        <th class="py-2 pr-4 font-semibold">Typical Example</th>
                        <th class="py-2 font-semibold">Response Target</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($incidentMatrix as $row)
                        <tr>
                            <td class="py-2 pr-4 font-medium text-gray-900">{{ $row['level'] }}</td>
                            <td class="py-2 pr-4 text-gray-700">{{ $row['example'] }}</td>
                            <td class="py-2 text-gray-700">{{ $row['target'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-base font-semibold text-gray-900 mb-3">Need a custom guide?</h3>
        <p class="text-sm text-gray-600 mb-4">Use Support Requests for missing documentation topics and we can expand this knowledge base with your workflow.</p>
        <a href="{{ route('super-admin.support-requests.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
            <i class="fas fa-headset mr-2"></i>Open Support Requests
        </a>
    </div>
</div>
@endsection

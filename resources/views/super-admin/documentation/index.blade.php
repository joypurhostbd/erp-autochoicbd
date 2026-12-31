@extends('layouts.super-admin')

@section('title', 'Documentation')
@section('subtitle', 'Installation, platform admin, tenant operations, and database reference')

@section('content')
@include('docs.partials.panel-doc-styles')

<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Documentation</h2>
        <p class="mt-1 text-sm text-gray-600">Full guides for deployment, Super Admin operations, tenant store usage, and database schema.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($guideLinks as $guide)
            <a href="{{ route($guide['route']) }}"
               class="group flex items-start gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm hover:border-orange-300 hover:shadow-md transition-all">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600 group-hover:bg-orange-100">
                    <i class="fas {{ $guide['icon'] }}"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold text-gray-900 group-hover:text-orange-700">{{ $guide['label'] }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ $guide['description'] }}</p>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection

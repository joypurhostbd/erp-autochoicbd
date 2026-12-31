@extends('layouts.super-admin')

@section('title', 'Module Details')
@section('subtitle', $module->name)

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $module->name }}</h1>
            <p class="text-sm text-gray-600 mt-1">{{ $module->slug }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('super-admin.modules.edit', $module) }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <a href="{{ route('super-admin.modules.index') }}" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Module Information</h3>
            <dl class="space-y-3">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                    <dd class="mt-1">
                        @if($module->is_active)
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-semibold">Active</span>
                        @else
                        <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm font-semibold">Inactive</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Type</dt>
                    <dd class="mt-1">
                        @if($module->is_core)
                        <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-semibold">Core Module</span>
                        @else
                        <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-semibold">Custom Module</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Category</dt>
                    <dd class="mt-1 text-gray-900 capitalize">{{ $module->category ?: 'Other' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Icon</dt>
                    <dd class="mt-1">
                        <i class="{{ $module->icon ?? 'fas fa-cube' }} text-2xl text-orange-600"></i>
                        <code class="ml-2 text-sm text-gray-600">{{ $module->icon ?? 'fas fa-cube' }}</code>
                    </dd>
                </div>
                @if($module->description)
                <div>
                    <dt class="text-sm font-medium text-gray-500">Description</dt>
                    <dd class="mt-1 text-gray-900">{{ $module->description }}</dd>
                </div>
                @endif
                @if(is_array($module->actions) && count($module->actions) > 0)
                <div>
                    <dt class="text-sm font-medium text-gray-500">Actions</dt>
                    <dd class="mt-1 flex flex-wrap gap-2">
                        @foreach($module->actions as $action)
                        <span class="px-2 py-1 text-xs rounded bg-indigo-100 text-indigo-700 uppercase">{{ $action }}</span>
                        @endforeach
                    </dd>
                </div>
                @endif
            </dl>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Assigned to Plans ({{ $module->plans->count() }})</h3>
            @if($module->plans->count() > 0)
            <div class="space-y-2">
                @foreach($module->plans as $plan)
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-tag text-orange-600"></i>
                        </div>
                        <div>
                            <span class="font-medium text-gray-900 block">{{ $plan->name }}</span>
                            <span class="text-xs text-gray-500">{{ $plan->slug }}</span>
                            @if($plan->is_active)
                            <span class="ml-2 px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded">Active</span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('super-admin.plans.show', $plan) }}" class="text-blue-600 hover:text-blue-700">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
                @endforeach
            </div>
            @else
            <div class="text-center py-8">
                <i class="fas fa-tags text-gray-300 text-4xl mb-3"></i>
                <p class="text-gray-500 mb-3">This module is not assigned to any plans.</p>
                <a href="{{ route('super-admin.plans.index') }}" class="text-blue-600 hover:text-blue-700 text-sm">
                    <i class="fas fa-plus mr-1"></i>Assign to a Plan
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection





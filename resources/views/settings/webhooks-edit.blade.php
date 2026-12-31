@extends('layouts.app')

@section('title', 'Edit Webhook')

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-webhook text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Edit webhook</h1>
                <p class="text-sm text-gray-600 mt-1">Update webhook URL and events</p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <form action="{{ route('settings.webhooks-api-keys.webhooks.update', $webhook) }}" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name (optional)</label>
                <input type="text" name="name" id="name" value="{{ old('name', $webhook->name) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                    placeholder="e.g. My integration">
            </div>
            <div>
                <label for="url" class="block text-sm font-medium text-gray-700 mb-1">URL <span class="text-red-500">*</span></label>
                <input type="url" name="url" id="url" required value="{{ old('url', $webhook->url) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                    placeholder="https://your-server.com/webhook">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Events</label>
                <div class="flex flex-wrap gap-3">
                    @foreach(\App\Models\Webhook::availableEvents() as $value => $label)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="events[]" value="{{ $value }}"
                                {{ in_array($value, old('events', $webhook->events ?? [])) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                            <span class="text-sm text-gray-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $webhook->is_active) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                    <span class="text-sm font-medium text-gray-700">Active</span>
                </label>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700">
                    <i class="fas fa-save mr-1"></i> Save changes
                </button>
                <a href="{{ route('settings.webhooks-api-keys') }}" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

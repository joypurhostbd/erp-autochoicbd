@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Store Profile</h1>
    <form method="POST" action="{{ route('settings.store.update') }}" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Store Name</label>
                <input type="text" name="store_name" value="{{ old('store_name', \App\Modules\Settings\Models\Setting::getValue('store_name')) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Phone</label>
                <input type="text" name="store_phone" value="{{ old('store_phone', \App\Modules\Settings\Models\Setting::getValue('store_phone')) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Email</label>
                <input type="email" name="store_email" value="{{ old('store_email', \App\Modules\Settings\Models\Setting::getValue('store_email')) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Website</label>
                <input type="url" name="store_website" value="{{ old('store_website', \App\Modules\Settings\Models\Setting::getValue('store_website')) }}" class="w-full border rounded p-2">
            </div>
        </div>
        <div class="mt-3">
            <label class="block text-sm font-medium">Address</label>
            <textarea name="store_address" rows="2" class="w-full border rounded p-2">{{ old('store_address', \App\Modules\Settings\Models\Setting::getValue('store_address')) }}</textarea>
        </div>
        <div class="mt-3">
            <label class="block text-sm font-medium">Tagline</label>
            <input type="text" name="store_tagline" value="{{ old('store_tagline', \App\Modules\Settings\Models\Setting::getValue('store_tagline')) }}" class="w-full border rounded p-2">
        </div>
        <div class="mt-3 grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Logo</label>
                <input type="file" name="store_logo" accept="image/*" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Favicon</label>
                <input type="file" name="store_favicon" accept="image/*" class="w-full border rounded p-2">
            </div>
        </div>
        <button type="submit" class="mt-4 bg-orange-600 text-white px-6 py-2 rounded">Save</button>
    </form>
</div>
@endsection

@extends('layouts.super-admin')

@section('title', 'Encrypted Sensitive Data')
@section('subtitle', 'Laravel encrypt and decrypt tools')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-rose-500 to-rose-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Encrypted Sensitive Data</h1>
                <p class="text-rose-100">Use Laravel Crypt to encrypt or decrypt sensitive values.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-rose-700 rounded-lg font-semibold hover:bg-rose-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">
                <i class="fas fa-lock text-rose-500 mr-2"></i>Encrypt Value
            </h2>
            <form method="POST" action="{{ route('super-admin.settings.encryption-tools.encrypt') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Plain Text</label>
                    <textarea name="plain_text"
                              rows="6"
                              class="w-full rounded-lg border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500"
                              placeholder="Enter sensitive text to encrypt...">{{ session('inputPlainText', '') }}</textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2 bg-rose-500 text-white rounded-lg font-semibold hover:bg-rose-600 smooth-transition">
                    <i class="fas fa-lock mr-2"></i>Encrypt
                </button>
            </form>

            @if(session('encryptedData'))
                <div class="mt-4 p-4 bg-rose-50 border border-rose-200 rounded-lg">
                    <p class="text-sm font-semibold text-rose-700 mb-2">Encrypted Output</p>
                    <textarea rows="6" readonly class="w-full rounded-lg border-rose-200 bg-white text-xs">{{ session('encryptedData') }}</textarea>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">
                <i class="fas fa-unlock text-indigo-500 mr-2"></i>Decrypt Value
            </h2>
            <form method="POST" action="{{ route('super-admin.settings.encryption-tools.decrypt') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Encrypted Text</label>
                    <textarea name="encrypted_text"
                              rows="6"
                              class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                              placeholder="Paste Laravel encrypted string...">{{ session('inputEncryptedText', '') }}</textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2 bg-indigo-500 text-white rounded-lg font-semibold hover:bg-indigo-600 smooth-transition">
                    <i class="fas fa-unlock mr-2"></i>Decrypt
                </button>
            </form>

            @if(session('decryptedData'))
                <div class="mt-4 p-4 bg-indigo-50 border border-indigo-200 rounded-lg">
                    <p class="text-sm font-semibold text-indigo-700 mb-2">Decrypted Output</p>
                    <textarea rows="6" readonly class="w-full rounded-lg border-indigo-200 bg-white text-xs">{{ session('decryptedData') }}</textarea>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection


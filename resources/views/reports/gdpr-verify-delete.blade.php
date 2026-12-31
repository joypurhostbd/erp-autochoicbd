@extends('layouts.app')

@section('title', 'Verify PIN - GDPR Data Deletion')

@section('content')
<div class="max-w-md mx-auto py-8 px-4">
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="bg-gradient-to-r from-red-500 to-red-600 px-8 py-6">
            <h1 class="text-2xl font-bold text-white flex items-center">
                <i class="fas fa-user-minus mr-3"></i>
                GDPR Right to Erasure
            </h1>
            <p class="text-red-100 text-sm mt-1">Enter Manager PIN to anonymize customer data</p>
        </div>

        <form method="POST" action="{{ route('reports.gdpr.delete') }}" class="p-8 space-y-6">
            @csrf
            <input type="hidden" name="customer_id" value="{{ $customer->id }}">
            <input type="hidden" name="confirm" value="DELETE">

            @if($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                    @foreach($errors->all() as $error)
                        <p class="text-sm">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="bg-amber-50 border-l-4 border-amber-500 rounded-lg p-4">
                <p class="text-sm text-amber-800 font-semibold mb-1">Customer to anonymize</p>
                <p class="text-gray-900">{{ $customer->name }}</p>
                @if($customer->email)
                    <p class="text-sm text-gray-600">{{ $customer->email }}</p>
                @endif
            </div>

            <div>
                <label for="pin" class="block text-sm font-medium text-gray-700 mb-2">Manager PIN <span class="text-red-500">*</span></label>
                <input type="password" id="pin" name="pin" required minlength="4" maxlength="8"
                    class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:border-red-500 focus:ring-2 focus:ring-red-200"
                    placeholder="Enter 4-8 digit PIN">
            </div>

            <div class="flex space-x-3 pt-4">
                <a href="{{ route('reports.gdpr') }}" class="flex-1 bg-gray-200 text-gray-700 font-medium text-sm py-2 px-4 rounded-lg hover:bg-gray-300 text-center">
                    <i class="fas fa-arrow-left mr-2"></i>Cancel
                </a>
                <button type="submit" class="flex-1 bg-red-600 text-white font-medium text-sm py-2 px-4 rounded-lg hover:bg-red-700">
                    <i class="fas fa-check mr-2"></i>Anonymize Data
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

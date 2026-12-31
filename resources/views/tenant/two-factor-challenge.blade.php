<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Two-Factor Authentication - POS System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-orange-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden border border-gray-100">
            <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white">Two-Factor Authentication</h2>
                <p class="text-indigo-100 text-sm mt-1">Enter the 6-digit code from your authenticator app</p>
            </div>

            <form method="POST" action="{{ route('tenant.login.two-factor.verify') }}" class="p-8 space-y-6">
                @csrf

                @if($errors->any())
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-lg">
                        <ul class="list-disc list-inside text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p class="text-sm text-gray-600">A code was sent to your authenticator app for <strong>{{ $email }}</strong></p>

                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-2">Verification code</label>
                    <input type="text" name="code" id="code" maxlength="8" required autofocus
                        class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg font-mono text-xl tracking-widest text-center focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                        placeholder="000000"
                        pattern="[0-9A-Za-z]{6,8}"
                        title="Enter 6-digit TOTP code or 8-character recovery code">
                    <p class="mt-1 text-xs text-gray-500">Enter the 6-digit code from your app, or an 8-character recovery code</p>
                </div>

                <button type="submit"
                    class="w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white font-semibold py-3 px-6 rounded-lg hover:from-indigo-600 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <i class="fas fa-check mr-2"></i> Verify
                </button>

                <div class="text-center">
                    <a href="{{ route('tenant.login') }}" class="text-sm text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left mr-1"></i> Use different account
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

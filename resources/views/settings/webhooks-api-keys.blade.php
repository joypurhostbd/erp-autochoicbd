@extends('layouts.app')

@section('title', 'Webhooks & API Keys')

@section('content')
<div class="max-w-5xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-violet-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-plug text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Webhooks & API Keys</h1>
                <p class="text-sm text-gray-600 mt-1">Manage API keys for integrations and webhooks for event notifications</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-lg flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('new_api_key'))
        <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-6">
            <h3 class="text-sm font-semibold text-amber-900 mb-2"><i class="fas fa-key mr-1"></i> Your new API key</h3>
            <p class="text-xs text-amber-800 mb-4">Copy this key now. You won't be able to see it again. Use it as <code class="bg-amber-100 px-1 rounded">Authorization: Bearer &lt;key&gt;</code></p>
            <div class="flex items-center gap-2">
                <code id="new-api-key" class="flex-1 bg-white p-3 rounded-lg border border-amber-200 font-mono text-sm break-all">{{ session('new_api_key') }}</code>
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('new-api-key').textContent); this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy', 2000)" class="px-4 py-2 rounded-lg text-sm font-medium bg-amber-600 text-white hover:bg-amber-700">Copy</button>
            </div>
        </div>
    @endif

    @if(session('new_webhook_secret'))
        <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-6">
            <h3 class="text-sm font-semibold text-amber-900 mb-2"><i class="fas fa-shield-alt mr-1"></i> New Webhook Secret</h3>
            <p class="text-xs text-amber-800 mb-4">Copy this secret key now. Use it in your receiving endpoint to verify the HMAC-SHA256 signature.</p>
            <div class="flex items-center gap-2">
                <code id="new-wh-secret" class="flex-1 bg-white p-3 rounded-lg border border-amber-200 font-mono text-sm break-all">{{ session('new_webhook_secret') }}</code>
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('new-wh-secret').textContent); this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy', 2000)" class="px-4 py-2 rounded-lg text-sm font-medium bg-amber-600 text-white hover:bg-amber-700">Copy</button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- API Keys --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-violet-50 to-purple-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-key text-violet-500"></i>
                API Keys
            </h2>
            <p class="text-sm text-gray-500 mt-1">Create API keys to authenticate external applications. Use as Bearer token in API requests.</p>
        </div>
        <div class="p-6">
            <form action="{{ route('settings.webhooks-api-keys.api-keys.store') }}" method="POST" class="flex gap-4 mb-6">
                @csrf
                <div class="flex-1">
                    <input type="text" name="name" required placeholder="e.g. Mobile app, Integration XYZ"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                        maxlength="255">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-violet-600 hover:bg-violet-700">
                    <i class="fas fa-plus mr-1"></i> Create API key
                </button>
            </form>

            @if($apiKeys->isEmpty())
                <p class="text-sm text-gray-500 py-4">No API keys yet. Create one to get started.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Key</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Last used</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($apiKeys as $key)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $key->name }}</td>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-600">{{ $key->getMaskedKey() }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $key->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form action="{{ route('settings.webhooks-api-keys.api-keys.destroy', $key) }}" method="POST" class="inline" onsubmit="return confirm('Delete this API key? It will stop working immediately.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Webhooks --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-webhook text-emerald-500"></i>
                Webhooks
            </h2>
            <p class="text-sm text-gray-500 mt-1">Configure webhook endpoints to receive real-time event notifications (e.g. sale completed, payment received).</p>
        </div>
        <div class="p-6">
            <form action="{{ route('settings.webhooks-api-keys.webhooks.store') }}" method="POST" class="space-y-4 mb-6">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="webhook_name" class="block text-sm font-medium text-gray-700 mb-1">Name (optional)</label>
                        <input type="text" name="name" id="webhook_name" placeholder="e.g. My integration"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <div>
                        <label for="webhook_url" class="block text-sm font-medium text-gray-700 mb-1">URL <span class="text-red-500">*</span></label>
                        <input type="url" name="url" id="webhook_url" required placeholder="https://your-server.com/webhook"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                            value="{{ old('url') }}">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Events</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach(\App\Models\Webhook::availableEvents() as $value => $label)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="events[]" value="{{ $value }}" {{ in_array($value, old('events', [])) ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                <span class="text-sm text-gray-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700">
                    <i class="fas fa-plus mr-1"></i> Add webhook
                </button>
            </form>

            @if($webhooks->isEmpty())
                <p class="text-sm text-gray-500 py-4">No webhooks configured. Add one to receive event notifications.</p>
            @else
                <div class="space-y-4">
                    @foreach($webhooks as $webhook)
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-medium text-gray-900">{{ $webhook->name ?: 'Unnamed webhook' }}</span>
                                        @if($webhook->is_active)
                                            <span class="px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Active</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">Inactive</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-600 truncate">{{ $webhook->url }}</p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Events: {{ implode(', ', array_map(fn($e) => \App\Models\Webhook::availableEvents()[$e] ?? $e, $webhook->events)) }}
                                    </p>
                                    @if($webhook->last_triggered_at)
                                        <p class="text-xs text-gray-400 mt-1">Last triggered: {{ $webhook->last_triggered_at->diffForHumans() }} @if($webhook->last_status_code)({{ $webhook->last_status_code }})@endif</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form action="{{ route('settings.webhooks-api-keys.webhooks.rotate-secret', $webhook) }}" method="POST" class="inline" onsubmit="return confirm('Rotate secret key for this webhook?');">
                                        @csrf
                                        <button type="submit" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Rotate Secret</button>
                                    </form>
                                    <a href="{{ route('settings.webhooks-api-keys.webhooks.edit', $webhook) }}" class="text-sm text-orange-600 hover:text-orange-800 font-medium">Edit</a>
                                    <form action="{{ route('settings.webhooks-api-keys.webhooks.destroy', $webhook) }}" method="POST" class="inline" onsubmit="return confirm('Delete this webhook?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:text-red-800 font-medium">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Developer Documentation --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-sky-50 to-blue-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-book text-sky-500"></i>
                Developer Documentation (API &amp; Webhooks)
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Use this as a quick reference to call the API and receive webhooks from any backend (PHP, Laravel, Node.js, etc.).
            </p>
        </div>
        <div class="p-6 space-y-6 text-sm text-gray-800">
            <div>
                <h3 class="text-base font-semibold text-gray-900 mb-2">1. Base URL &amp; Authentication</h3>
                <ul class="list-disc list-inside space-y-1 text-sm">
                    <li>
                        <strong>Base URL</strong>:
                        <code class="bg-gray-100 px-1 py-0.5 rounded">
                            {{ url('/api') }}
                        </code>
                    </li>
                    <li>
                        <strong>Authentication</strong>:
                        Use an API key created above as a Bearer token in the
                        <code class="bg-gray-100 px-1 py-0.5 rounded">Authorization</code> header:
                        <code class="bg-gray-100 px-1 py-0.5 rounded">Authorization: Bearer YOUR_API_KEY</code>
                    </li>
                    <li>
                        <strong>Content type</strong>:
                        <code class="bg-gray-100 px-1 py-0.5 rounded">Content-Type: application/json</code> for POST/PUT requests.
                    </li>
                </ul>
            </div>

            <div>
                <h3 class="text-base font-semibold text-gray-900 mb-2">2. Example – Fetch products (PHP cURL)</h3>
                <pre class="bg-gray-900 text-gray-100 text-xs rounded-lg p-4 overflow-x-auto"><code>$apiKey = 'YOUR_API_KEY_HERE';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => '{{ url('/api/products') }}',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
]);

$response = curl_exec($ch);
if ($response === false) {
    throw new \RuntimeException('cURL error: ' . curl_error($ch));
}
curl_close($ch);

$data = json_decode($response, true);</code></pre>
            </div>

            <div>
                <h3 class="text-base font-semibold text-gray-900 mb-2">3. Example – Fetch products (Laravel HTTP client)</h3>
                <pre class="bg-gray-900 text-gray-100 text-xs rounded-lg p-4 overflow-x-auto"><code>use Illuminate\Support\Facades\Http;

$apiKey = 'YOUR_API_KEY_HERE';

$response = Http::withToken($apiKey)
    -&gt;acceptJson()
    -&gt;get('{{ url('/api/products') }}');

if ($response-&gt;failed()) {
    throw new \RuntimeException('API request failed: ' . $response-&gt;body());
}

$products = $response-&gt;json();</code></pre>
            </div>

            <div>
                <h3 class="text-base font-semibold text-gray-900 mb-2">4. Webhook HTTP request format</h3>
                <p class="mb-2">
                    When a configured event occurs (for an active webhook), the system will send an HTTP
                    <strong>POST</strong> request to your webhook URL with a JSON body similar to:
                </p>
                <pre class="bg-gray-900 text-gray-100 text-xs rounded-lg p-4 overflow-x-auto"><code>{
  "id": "evt_1234567890",
  "event": "sale.completed",
  "tenant_id": "your-tenant-id",
  "triggered_at": "2025-02-16T14:30:00Z",
  "data": {
    "order_id": 123,
    "order_number": "SO-2025-0001",
    "total_amount": 1500.50,
    "currency": "BDT",
    "status": "completed",
    "customer": {
      "id": 10,
      "name": "John Doe",
      "phone": "017XXXXXXXX"
    }
  }
}</code></pre>
                <p class="mt-2 text-xs text-gray-500">
                    The exact <code>data</code> structure depends on the event type
                    (e.g. <code>sale.created</code>, <code>payment.received</code>, <code>customer.created</code>, <code>product.low_stock</code>).
                </p>
            </div>

            <div>
                <h3 class="text-base font-semibold text-gray-900 mb-2">5. Verifying webhooks (signature)</h3>
                <p class="mb-2">
                    Each webhook has a secret (generated automatically). You can use it in your handler to verify
                    that the request really comes from this system:
                </p>
                <ul class="list-disc list-inside space-y-1 text-sm">
                    <li>Read the raw request body (JSON string).</li>
                    <li>Compute an HMAC SHA-256 signature using the webhook secret.</li>
                    <li>Compare it with the value sent in a dedicated header (e.g. <code>X-Webhook-Signature</code>).</li>
                </ul>
                <pre class="bg-gray-900 text-gray-100 text-xs rounded-lg p-4 overflow-x-auto"><code>// Example (plain PHP in your webhook endpoint)
$secret   = 'YOUR_WEBHOOK_SECRET_HERE'; // from this page
$payload  = file_get_contents('php://input');
$expected = hash_hmac('sha256', $payload, $secret);
$received = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';

if (!hash_equals($expected, $received)) {
    http_response_code(400);
    exit('Invalid signature');
}</code></pre>
                <p class="mt-2 text-xs text-gray-500">
                    In Laravel, you can access the payload via <code>$request-&gt;getContent()</code> and the header
                    via <code>$request-&gt;header('X-Webhook-Signature')</code>.
                </p>
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to Settings
        </a>
    </div>
</div>
@endsection

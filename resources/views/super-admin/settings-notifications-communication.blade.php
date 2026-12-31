@extends('layouts.super-admin')

@section('title', 'Notifications & Communication')
@section('subtitle', 'Channel status and communication tools')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-pink-500 to-pink-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Notifications & Communication</h1>
                <p class="text-pink-100">Manage channel readiness and send test communication.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('super-admin.support-requests.index') }}"
                   class="px-4 py-2 bg-white/15 text-white rounded-lg font-semibold hover:bg-white/25 smooth-transition border border-white/30">
                    <i class="fas fa-headset mr-2"></i>Open Support Inbox
                </a>
                <a href="{{ route('super-admin.settings') }}"
                   class="px-4 py-2 bg-white text-pink-700 rounded-lg font-semibold hover:bg-pink-50 smooth-transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Settings
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl border border-pink-100 shadow-sm p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Subscription End-Date Alerts</p>
            <p class="mt-2 text-2xl font-bold text-pink-700">{{ $renewalCandidates->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Tenants due in next {{ $renewalDays }} day(s)</p>
        </div>
        <div class="bg-white rounded-xl border border-violet-100 shadow-sm p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">New Subscriptions</p>
            <p class="mt-2 text-2xl font-bold text-violet-700">{{ $newSubscriptionCandidates->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Created in last {{ $newSubscriptionDays }} day(s)</p>
        </div>
        <div class="bg-white rounded-xl border border-red-100 shadow-sm p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Resource Alerts</p>
            <p class="mt-2 text-2xl font-bold text-red-700">{{ $resourceCandidates->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">At/above {{ $resourceThreshold }}% usage</p>
        </div>
        <div class="bg-white rounded-xl border border-amber-100 shadow-sm p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Open Support Requests</p>
            <p class="mt-2 text-2xl font-bold text-amber-700">{{ $supportOpenCount ?? 0 }}</p>
            <p class="text-xs text-gray-500 mt-1">Need super-admin follow-up</p>
        </div>
        <div class="bg-white rounded-xl border border-emerald-100 shadow-sm p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Replied Today</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $supportRepliedTodayCount ?? 0 }}</p>
            <p class="text-xs text-gray-500 mt-1">Closed total: {{ $supportClosedCount ?? 0 }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
            <h2 class="text-lg font-bold text-gray-900 mb-3">
                <i class="fas fa-envelope text-pink-600 mr-2"></i>Email Channel
            </h2>
            <div class="space-y-2 text-sm text-gray-700">
                <div><strong>Status:</strong> {{ $emailStatus['configured'] ? 'Configured' : 'Not configured' }}</div>
                <div><strong>Mailer:</strong> {{ strtoupper($emailStatus['mailer'] ?: 'N/A') }}</div>
                <div><strong>From:</strong> {{ $emailStatus['from_name'] ?: '-' }} ({{ $emailStatus['from_address'] ?: '-' }})</div>
                <div><strong>Host/Port:</strong> {{ $emailStatus['host'] ?: '-' }} / {{ $emailStatus['port'] ?: '-' }}</div>
            </div>
            <a href="{{ route('super-admin.settings') }}" class="inline-flex mt-4 items-center px-3 py-2 bg-pink-100 text-pink-700 rounded-lg text-xs font-semibold hover:bg-pink-200">
                <i class="fas fa-cog mr-1"></i>Update Email Config
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
            <h2 class="text-lg font-bold text-gray-900 mb-3">
                <i class="fas fa-sms text-pink-600 mr-2"></i>SMS Channel
            </h2>
            <div class="space-y-2 text-sm text-gray-700">
                <div><strong>Status:</strong> {{ $smsStatus['configured'] ? 'Configured' : 'Not configured' }}</div>
                <div><strong>Enabled:</strong> {{ $smsStatus['enabled'] ? 'Yes' : 'No' }}</div>
                <div><strong>Provider:</strong> {{ $smsStatus['provider'] === 'joypur' ? 'Joypur Host' : strtoupper($smsStatus['provider'] ?: 'N/A') }}</div>
                <div><strong>{{ $smsStatus['provider'] === 'joypur' ? 'Sender ID' : 'From Number' }}:</strong> {{ $smsStatus['from_number'] ?: '-' }}</div>
            </div>
            <a href="{{ route('super-admin.settings') }}" class="inline-flex mt-4 items-center px-3 py-2 bg-pink-100 text-pink-700 rounded-lg text-xs font-semibold hover:bg-pink-200">
                <i class="fas fa-cog mr-1"></i>Update SMS Config
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <h2 class="text-lg font-bold text-gray-900 mb-4">
            <i class="fas fa-paper-plane text-pink-600 mr-2"></i>Send Test Email
        </h2>
        <form method="POST" action="{{ route('super-admin.settings.notifications-communication.test-email') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Recipient Email</label>
                <input type="email" name="recipient_email" value="{{ old('recipient_email') }}"
                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                       placeholder="admin@example.com" required>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Subject</label>
                <input type="text" name="subject" value="{{ old('subject', 'Test Notification from Super Admin') }}"
                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                       required>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Message</label>
                <textarea name="message" rows="4"
                          class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                          required>{{ old('message', 'This is a test communication email from Super Admin settings.') }}</textarea>
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="px-4 py-2 bg-pink-600 text-white rounded-lg font-semibold hover:bg-pink-700 smooth-transition">
                    <i class="fas fa-paper-plane mr-1"></i>Send Test Email
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <h2 class="text-lg font-bold text-gray-900 mb-4">
            <i class="fas fa-bell text-pink-600 mr-2"></i>Smart Notifications
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-900">Subscription End-Date Coming</h3>
                    <span class="text-xs px-2 py-1 rounded bg-amber-100 text-amber-800 font-semibold">{{ $renewalCandidates->count() }} tenants</span>
                </div>
                <form method="POST" action="{{ route('super-admin.settings.notifications-communication.send-renewal-reminders') }}" class="space-y-3 js-confirmable-form"
                      data-confirm-title="Send Subscription End-Date Alerts?"
                      data-confirm-message="This will notify all matched tenants by email and in-app notification. Continue?"
                      data-confirm-cta="Yes, send alerts">
                    @csrf
                    <div>
                        <label class="block text-sm text-gray-700 mb-1">Notify before (days)</label>
                        <input type="number" name="renewal_days" value="{{ $renewalDays }}" min="1" max="30"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-lg font-semibold hover:bg-amber-700 smooth-transition">
                        <i class="fas fa-calendar-alt mr-1"></i>Send Renewal Reminders
                    </button>
                </form>
                @if($renewalCandidates->isNotEmpty())
                    <p class="text-xs text-gray-500 mt-3">Next due: {{ optional($renewalCandidates->first()->subscription_ends_at)->format('d M Y') }}</p>
                    <div class="mt-3 rounded-lg border border-amber-100 bg-amber-50/60 p-2.5 space-y-1.5">
                        @foreach($renewalCandidates->take(3) as $tenant)
                            <div class="text-xs text-gray-700">
                                <span class="font-semibold">{{ $tenant->id }}</span>
                                <span class="text-gray-500">| {{ $tenant->contact_email }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-900">New Subscriptions</h3>
                    <span class="text-xs px-2 py-1 rounded bg-violet-100 text-violet-800 font-semibold">{{ $newSubscriptionCandidates->count() }} tenants</span>
                </div>
                <p class="text-sm text-gray-600">These are newly created tenant subscriptions that need onboarding attention.</p>
                @if($newSubscriptionCandidates->isNotEmpty())
                    <div class="mt-3 rounded-lg border border-violet-100 bg-violet-50/60 p-2.5 space-y-1.5">
                        @foreach($newSubscriptionCandidates->take(3) as $tenant)
                            <div class="text-xs text-gray-700">
                                <span class="font-semibold">{{ $tenant->id }}</span>
                                <span class="text-gray-500">| {{ $tenant->contact_email ?: '-' }}</span>
                                <span class="text-violet-700 font-semibold">| {{ strtoupper($tenant->plan ?: '-') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-500 mt-3">No new subscriptions in this window.</p>
                @endif
            </div>

            <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-900">Resource Limit Reach</h3>
                    <span class="text-xs px-2 py-1 rounded bg-red-100 text-red-800 font-semibold">{{ $resourceCandidates->count() }} tenants</span>
                </div>
                <form method="POST" action="{{ route('super-admin.settings.notifications-communication.send-resource-limit-alerts') }}" class="space-y-3 js-confirmable-form"
                      data-confirm-title="Send Resource Usage Alerts?"
                      data-confirm-message="This will notify tenants above your threshold by email and in-app notification. Continue?"
                      data-confirm-cta="Yes, send alerts">
                    @csrf
                    <div>
                        <label class="block text-sm text-gray-700 mb-1">Threshold (%)</label>
                        <input type="number" name="resource_threshold" value="{{ $resourceThreshold }}" min="70" max="100"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700 smooth-transition">
                        <i class="fas fa-exclamation-triangle mr-1"></i>Send Resource Alerts
                    </button>
                </form>
                @if($resourceCandidates->isNotEmpty())
                    <p class="text-xs text-gray-500 mt-3">Top usage: {{ $resourceCandidates->first()['tenant']->id }} ({{ $resourceCandidates->first()['max_percent'] }}%)</p>
                    <div class="mt-3 rounded-lg border border-red-100 bg-red-50/60 p-2.5 space-y-1.5">
                        @foreach($resourceCandidates->take(3) as $item)
                            <div class="text-xs text-gray-700">
                                <span class="font-semibold">{{ $item['tenant']->id }}</span>
                                <span class="text-gray-500">| {{ $item['tenant']->contact_email }}</span>
                                <span class="text-red-700 font-semibold">| {{ $item['max_percent'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-3">"Others" notifications are covered by the custom broadcast form below.</p>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <h2 class="text-lg font-bold text-gray-900 mb-4">
            <i class="fas fa-bullhorn text-pink-600 mr-2"></i>Notify All Tenants (Email Broadcast)
        </h2>
        <form method="POST" action="{{ route('super-admin.settings.notifications-communication.broadcast-tenants') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 js-confirmable-form"
              data-confirm-title="Broadcast Tenant Notification?"
              data-confirm-message="This will send a bulk message to selected tenant contacts and create tenant in-app notifications. Continue?"
              data-confirm-cta="Yes, send broadcast">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Scope</label>
                <select name="active_only" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                    <option value="1">Active tenants only</option>
                    <option value="0">All tenants with contact email</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Subject</label>
                <input type="text" name="subject" value="{{ old('subject', 'Important Notification from Super Admin') }}"
                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                       required>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Message</label>
                <textarea name="message" rows="5"
                          class="w-full rounded-lg border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                          placeholder="Type message for all tenant contacts..."
                          required>{{ old('message') }}</textarea>
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="px-4 py-2 bg-pink-600 text-white rounded-lg font-semibold hover:bg-pink-700 smooth-transition">
                    <i class="fas fa-bullhorn mr-1"></i>Send To All Tenants
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Recent Notification Activity</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">When</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Action</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($activityLogs as $log)
                        @php
                            $isFailed = str_contains((string) $log->action, 'failed') || (int) ($log->status_code ?? 0) >= 400;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ optional($log->created_at)->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-medium">{{ $log->user_name ?? 'System' }}</div>
                                <div class="text-xs text-gray-500">{{ $log->user_email ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <div>{{ $log->action ?? '-' }}</div>
                                <div class="truncate max-w-md">{{ $log->route_name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $isFailed ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                    {{ $isFailed ? 'Failed' : 'Success' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">No notification activity found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-gray-100">
            {{ $activityLogs->links() }}
        </div>
    </div>
</div>

<div id="confirm-alert-modal" class="fixed inset-0 z-[80] hidden">
    <div class="absolute inset-0 bg-gray-900/60"></div>
    <div class="relative z-[81] flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="border-b border-gray-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <i class="fas fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <h3 id="confirm-alert-title" class="text-base font-bold text-gray-900">Confirm Action</h3>
                        <p class="text-xs text-gray-500">Please review before submitting.</p>
                    </div>
                </div>
            </div>
            <div class="px-5 py-4">
                <p id="confirm-alert-message" class="text-sm text-gray-700 leading-relaxed">
                    Are you sure you want to continue?
                </p>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-gray-100 px-5 py-4 bg-gray-50 rounded-b-2xl">
                <button type="button" id="confirm-alert-cancel"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>
                <button type="button" id="confirm-alert-submit"
                        class="inline-flex items-center rounded-lg bg-pink-600 px-4 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('confirm-alert-modal');
        const titleEl = document.getElementById('confirm-alert-title');
        const messageEl = document.getElementById('confirm-alert-message');
        const cancelBtn = document.getElementById('confirm-alert-cancel');
        const submitBtn = document.getElementById('confirm-alert-submit');
        if (!modal || !titleEl || !messageEl || !cancelBtn || !submitBtn) {
            return;
        }

        let pendingForm = null;
        const closeModal = () => {
            modal.classList.add('hidden');
            pendingForm = null;
        };

        document.querySelectorAll('form.js-confirmable-form').forEach((form) => {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === '1') {
                    form.dataset.confirmed = '0';
                    return;
                }

                event.preventDefault();
                pendingForm = form;
                titleEl.textContent = form.dataset.confirmTitle || 'Confirm Action';
                messageEl.textContent = form.dataset.confirmMessage || 'Are you sure you want to continue?';
                submitBtn.textContent = form.dataset.confirmCta || 'Confirm';
                modal.classList.remove('hidden');
            });
        });

        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function (event) {
            if (event.target === modal || event.target.classList.contains('bg-gray-900/60')) {
                closeModal();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        submitBtn.addEventListener('click', function () {
            if (!pendingForm) {
                closeModal();
                return;
            }
            pendingForm.dataset.confirmed = '1';
            pendingForm.submit();
        });
    })();
</script>
@endsection


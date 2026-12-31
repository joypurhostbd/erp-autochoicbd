<div class="space-y-6">
    <!-- Communication Header -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-teal-500 to-teal-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-comments text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Communication Log</h2>
                    <p class="text-sm text-gray-600">SMS & email history for {{ $customer->name }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if(((float)($customer->due_balance ?? 0) + (float)$customer->getTotalDueAmount()) > 0)
                    @hasPermission('customers.edit')
                    <button type="button" onclick="openDueReminderModal()" class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-lg text-white bg-purple-600 hover:bg-purple-700 transition-colors">
                        <i class="fas fa-paper-plane mr-2"></i> Send Due Reminder
                    </button>
                    @endhasPermission
                @endif
                @hasPermission('customers.edit')
                <button type="button" onclick="document.getElementById('communicationLogModal').classList.remove('hidden')" class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-lg text-white bg-teal-600 hover:bg-teal-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i> Add entry
                </button>
                @endhasPermission
            </div>
        </div>

        @if($customer->communicationLogs && $customer->communicationLogs->count() > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3 pl-4 pr-3 text-left text-xs font-semibold text-gray-700 uppercase">Date</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Channel</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Recipient</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Subject / Preview</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @foreach($customer->communicationLogs as $log)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-500">{{ $log->sent_at ? $log->sent_at->format('M d, Y H:i') : $log->created_at->format('M d, Y H:i') }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                            @if($log->channel === 'email')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-envelope mr-1"></i>EMAIL
                                </span>
                            @elseif($log->channel === 'whatsapp')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">
                                    <i class="fab fa-whatsapp mr-1"></i>WHATSAPP
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-sms mr-1"></i>SMS
                                </span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-600">{{ $log->recipient ?? '&mdash;' }}</td>
                        <td class="px-3 py-3 text-sm text-gray-700 max-w-xs truncate" title="{{ $log->subject ?? \Str::limit(strip_tags($log->body ?? ''), 80) }}">{{ $log->subject ?? \Str::limit(strip_tags($log->body ?? ''), 40) ?: '&mdash;' }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                @if($log->status === 'sent') bg-green-100 text-green-800
                                @elseif($log->status === 'failed') bg-red-100 text-red-800
                                @else bg-gray-100 text-gray-800
                                @endif">{{ ucfirst($log->status) }}</span>
                        </td>
                    </tr>
                    @if($log->body && strlen($log->body) > 0)
                    <tr class="bg-gray-50/50">
                        <td colspan="5" class="px-4 py-2 text-xs text-gray-600 border-b border-gray-100">
                            <span class="font-medium text-gray-500">Body:</span> {{ \Str::limit(strip_tags($log->body), 120) }}
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="text-center py-12">
            <i class="fas fa-comments text-4xl text-gray-300 mb-4 block"></i>
            <p class="text-sm text-gray-500 mb-2">No communication log entries yet.</p>
            <p class="text-xs text-gray-400">Add an entry to record SMS or email sent to this customer.</p>
        </div>
        @endif
    </div>
</div>

<!-- Communication Log Modal -->
@hasPermission('customers.edit')
<div id="communicationLogModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-10 mx-auto p-5 border max-w-lg shadow-lg rounded-xl bg-white">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Add communication log entry</h3>
            <button type="button" onclick="document.getElementById('communicationLogModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="{{ route('customers.communication-log.store', $customer) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="comm_channel" class="block text-sm font-medium text-gray-700 mb-1">Channel</label>
                <select name="channel" id="comm_channel" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <option value="sms">SMS</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="email">Email</option>
                </select>
            </div>
            <div>
                <label for="comm_recipient" class="block text-sm font-medium text-gray-700 mb-1">Recipient</label>
                <input type="text" name="recipient" id="comm_recipient" value="{{ $customer->email ?? $customer->phone ?? '' }}" placeholder="Phone or email" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
            </div>
            <div id="comm_subject_wrap">
                <label for="comm_subject" class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                <input type="text" name="subject" id="comm_subject" maxlength="500" placeholder="Email subject (optional for SMS/WhatsApp)" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
            </div>
            <div>
                <label for="comm_body" class="block text-sm font-medium text-gray-700 mb-1">Body / Message</label>
                <textarea name="body" id="comm_body" rows="4" placeholder="Message content..." class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"></textarea>
            </div>
            <div>
                <label for="comm_status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="comm_status" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <option value="sent">Sent</option>
                    <option value="failed">Failed</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <div>
                <label for="comm_sent_at" class="block text-sm font-medium text-gray-700 mb-1">Date & time sent</label>
                <input type="datetime-local" name="sent_at" id="comm_sent_at" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('communicationLogModal').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-teal-600 rounded-lg hover:bg-teal-700">Add entry</button>
            </div>
        </form>
    </div>
</div>

<!-- Send Due Reminder Modal -->
<div id="dueReminderModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-10 mx-auto p-5 border max-w-lg shadow-lg rounded-2xl bg-white">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-purple-600 text-white flex items-center justify-center shadow-xs">
                    <i class="fas fa-paper-plane text-sm"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Send Due Payment Reminder</h3>
                    <p class="text-xs text-gray-500">Dispatch reminder to {{ $customer->name }}</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('dueReminderModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times text-lg"></i></button>
        </div>

        @php
            $custTotalDue = (float) ($customer->due_balance ?? 0) + (float) $customer->getTotalDueAmount();
            $storeName = (string) \App\Modules\Settings\Models\Setting::getValue('store_name', config('app.name', 'MaccPro'));
        @endphp

        <form action="{{ route('customers.send-due-notification', $customer) }}" method="POST" class="space-y-4">
            @csrf
            <div class="p-3.5 bg-purple-50 rounded-xl border border-purple-100 flex items-center justify-between">
                <span class="text-xs font-semibold text-purple-900">Total Outstanding Due:</span>
                <span class="text-base font-bold text-purple-700">{{ number_format($custTotalDue, 2) }} BDT</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Select Channels</label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="flex items-center gap-2 p-2.5 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-purple-50 hover:border-purple-200">
                        <input type="checkbox" name="channels[]" value="sms" checked class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                        <span class="text-xs font-medium text-gray-800 flex items-center gap-1"><i class="fas fa-sms text-green-600"></i> SMS</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-purple-50 hover:border-purple-200">
                        <input type="checkbox" name="channels[]" value="whatsapp" checked class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                        <span class="text-xs font-medium text-gray-800 flex items-center gap-1"><i class="fab fa-whatsapp text-emerald-600"></i> WhatsApp</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-purple-50 hover:border-purple-200">
                        <input type="checkbox" name="channels[]" value="email" checked class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                        <span class="text-xs font-medium text-gray-800 flex items-center gap-1"><i class="fas fa-envelope text-blue-600"></i> Email</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="custom_due_message" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Custom Message (Optional)</label>
                <textarea name="custom_message" id="custom_due_message" rows="4"
                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-purple-500 focus:ring-purple-500 sm:text-sm text-xs font-mono"
                    placeholder="Leave blank to use default template from settings. Variables: {customer_name}, {due_amount}, {company_name}"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('dueReminderModal').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50">Cancel</button>
                <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-purple-600 rounded-xl hover:bg-purple-700 shadow-xs">
                    <i class="fas fa-paper-plane mr-2"></i> Send Reminder Now
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDueReminderModal() {
    const m = document.getElementById('dueReminderModal');
    if (m) m.classList.remove('hidden');
}

document.getElementById('comm_channel')?.addEventListener('change', function() {
    var recipient = document.getElementById('comm_recipient');
    if (recipient && !recipient.value) recipient.placeholder = this.value === 'email' ? 'Email address' : 'Phone number';
});
(function() {
    var el = document.getElementById('comm_sent_at');
    if (el) { var now = new Date(); now.setMinutes(now.getTimezoneOffset() * -1); el.value = now.toISOString().slice(0, 16); }
})();
</script>
@endhasPermission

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
                    <p class="text-sm text-gray-600">SMS & email history for {{ $supplier->name }}</p>
                </div>
            </div>
            @hasPermission('suppliers.edit')
            <button type="button" onclick="document.getElementById('supplierCommunicationLogModal').classList.remove('hidden')" class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-lg text-white bg-teal-600 hover:bg-teal-700 transition-colors">
                <i class="fas fa-plus mr-2"></i> Add entry
            </button>
            @endhasPermission
        </div>

        @if($supplier->communicationLogs && $supplier->communicationLogs->count() > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3 pl-4 pr-3 text-left text-xs font-semibold text-gray-700 uppercase">Date</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Channel</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Recipient</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Subject / Preview</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Status</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-700">Created By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @foreach($supplier->communicationLogs as $log)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-500">{{ $log->sent_at ? $log->sent_at->format('M d, Y H:i') : $log->created_at->format('M d, Y H:i') }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $log->channel === 'email' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                                <i class="fas fa-{{ $log->channel === 'email' ? 'envelope' : 'sms' }} mr-1"></i>{{ strtoupper($log->channel) }}
                            </span>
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
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500">{{ $log->creator->name ?? 'System' }}</td>
                    </tr>
                    @if($log->body && strlen($log->body) > 0)
                    <tr class="bg-gray-50/50">
                        <td colspan="6" class="px-4 py-2 text-xs text-gray-600 border-b border-gray-100">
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
            <p class="text-xs text-gray-400">Add an entry to record SMS or email sent to this supplier.</p>
        </div>
        @endif
    </div>
</div>

<!-- Communication Log Modal -->
@hasPermission('suppliers.edit')
<div id="supplierCommunicationLogModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-10 mx-auto p-5 border max-w-lg shadow-lg rounded-xl bg-white">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Add communication log entry</h3>
            <button type="button" onclick="document.getElementById('supplierCommunicationLogModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="{{ route('suppliers.communication-log.store', $supplier) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="supp_comm_channel" class="block text-sm font-medium text-gray-700 mb-1">Channel</label>
                <select name="channel" id="supp_comm_channel" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <option value="sms">SMS</option>
                    <option value="email">Email</option>
                </select>
            </div>
            <div>
                <label for="supp_comm_recipient" class="block text-sm font-medium text-gray-700 mb-1">Recipient</label>
                <input type="text" name="recipient" id="supp_comm_recipient" value="{{ $supplier->email ?? $supplier->phone ?? '' }}" placeholder="Phone or email" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
            </div>
            <div id="supp_comm_subject_wrap">
                <label for="supp_comm_subject" class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                <input type="text" name="subject" id="supp_comm_subject" maxlength="500" placeholder="Email subject (optional for SMS)" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
            </div>
            <div>
                <label for="supp_comm_body" class="block text-sm font-medium text-gray-700 mb-1">Body / Message</label>
                <textarea name="body" id="supp_comm_body" rows="4" placeholder="Message content..." class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"></textarea>
            </div>
            <div>
                <label for="supp_comm_status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="supp_comm_status" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    <option value="sent">Sent</option>
                    <option value="failed">Failed</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <div>
                <label for="supp_comm_sent_at" class="block text-sm font-medium text-gray-700 mb-1">Date & time sent</label>
                <input type="datetime-local" name="sent_at" id="supp_comm_sent_at" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('supplierCommunicationLogModal').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-teal-600 rounded-lg hover:bg-teal-700">Add entry</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('supp_comm_channel')?.addEventListener('change', function() {
    var recipient = document.getElementById('supp_comm_recipient');
    if (recipient && !recipient.value) recipient.placeholder = this.value === 'email' ? 'Email address' : 'Phone number';
});
(function() {
    var el = document.getElementById('supp_comm_sent_at');
    if (el) { var now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset()); el.value = now.toISOString().slice(0, 16); }
})();
</script>
@endhasPermission

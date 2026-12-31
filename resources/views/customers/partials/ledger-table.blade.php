<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-300">
        <thead class="bg-gray-50">
            <tr>
                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Date</th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Type</th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Reference</th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Description</th>
                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Debit</th>
                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Credit</th>
                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Balance</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 bg-white">
            @forelse($transactions as $index => $transaction)
            <tr class="hover:bg-gray-50 {{ $index === 0 ? 'bg-blue-50' : '' }}">
                <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-500 sm:pl-6">
                    {{ $transaction->date instanceof \Carbon\Carbon ? $transaction->date->format('M d, Y') : $transaction->date }}
                </td>
                <td class="whitespace-nowrap px-3 py-3 text-sm">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                        @if($transaction->type === 'Sale') bg-indigo-100 text-indigo-800
                        @elseif($transaction->type === 'Payment') bg-green-100 text-green-800
                        @elseif($transaction->type === 'Due Added') bg-red-100 text-red-800
                        @elseif($transaction->type === 'Due Payment') bg-green-100 text-green-800
                        @elseif($transaction->type === 'Sales Return') bg-amber-100 text-amber-800
                        @elseif($transaction->type === 'Refund Paid') bg-purple-100 text-purple-800
                        @elseif($transaction->type === 'Store Credit') bg-teal-100 text-teal-800
                        @elseif($transaction->type === 'Store Debit') bg-orange-100 text-orange-800
                        @else bg-gray-100 text-gray-800
                        @endif">
                        {{ $transaction->type }}
                    </span>
                </td>
                <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500 font-mono">
                    {{ $transaction->reference }}
                    @if(isset($transaction->receipt_url) && $transaction->receipt_url)
                        <div class="mt-1">
                            <a href="{{ $transaction->receipt_url }}" target="_blank" class="inline-flex items-center px-2 py-0.5 text-2xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 hover:text-slate-900 rounded border border-slate-200 shadow-2xs transition-colors" title="Print Receipt">
                                <i class="fas fa-print mr-1 text-slate-500"></i> Receipt
                            </a>
                        </div>
                    @endif
                </td>
                <td class="px-3 py-3 text-sm text-gray-700 max-w-xs truncate" title="{{ $transaction->description }}">{{ $transaction->description }}</td>
                <td class="whitespace-nowrap px-3 py-3 text-sm text-right {{ $transaction->debit > 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                    {{ $transaction->debit > 0 ? number_format($transaction->debit, 2) : '-' }}
                </td>
                <td class="whitespace-nowrap px-3 py-3 text-sm text-right {{ $transaction->credit > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }}">
                    {{ $transaction->credit > 0 ? number_format($transaction->credit, 2) : '-' }}
                </td>
                <td class="whitespace-nowrap px-3 py-3 text-sm text-right font-semibold {{ $transaction->running_balance >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                    {{ number_format($transaction->running_balance, 2) }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">
                    <i class="fas fa-inbox text-3xl text-gray-300 mb-3 block"></i>
                    No transactions found for the selected period.
                </td>
            </tr>
            @endforelse
        </tbody>
        @if($transactions->count() > 1)
        <tfoot class="bg-gray-50 border-t-2 border-gray-300">
            <tr>
                <td colspan="4" class="py-3 pl-4 pr-3 text-sm font-bold text-gray-900 sm:pl-6 text-right">Totals</td>
                <td class="px-3 py-3 text-sm text-right font-bold text-red-600">{{ number_format($totalDebits, 2) }}</td>
                <td class="px-3 py-3 text-sm text-right font-bold text-green-600">{{ number_format($totalCredits, 2) }}</td>
                <td class="px-3 py-3 text-sm text-right font-bold {{ $closingBalance >= 0 ? 'text-gray-900' : 'text-red-600' }}">{{ number_format($closingBalance, 2) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>

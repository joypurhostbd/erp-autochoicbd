@extends('layouts.super-admin')

@section('title', 'Invoices & Billing')
@section('subtitle', 'Manage subscription billing, payment receipts, and gateway settlements')

@section('content')
<div class="space-y-5">
    <!-- Header Controls -->
    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Platform Invoices</h1>
            <p class="text-xs text-slate-500">System billing records, tenant subscription payments, and dues</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.dashboard') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm transition">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Invoices Table Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-file-invoice-dollar text-orange-500 text-xs"></i>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">All Invoices</h2>
            </div>
            <span class="text-xs text-slate-500 font-mono">
                Showing {{ $invoices->count() }} of {{ $invoices->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] border-b border-slate-200 tracking-wider">
                    <tr>
                        <th class="py-2.5 px-4">Invoice #</th>
                        <th class="py-2.5 px-4">Tenant</th>
                        <th class="py-2.5 px-4">Plan</th>
                        <th class="py-2.5 px-4 text-right">Amount</th>
                        <th class="py-2.5 px-4 text-right">Paid</th>
                        <th class="py-2.5 px-4 text-right">Due</th>
                        <th class="py-2.5 px-4">Status</th>
                        <th class="py-2.5 px-4">Date</th>
                        <th class="py-2.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $invoice)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-2.5 px-4 whitespace-nowrap font-mono font-bold text-slate-900">
                            <a href="{{ route('super-admin.invoices.show', $invoice->id) }}" class="hover:text-orange-600">
                                {{ $invoice->invoice_number }}
                            </a>
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap">
                            <div class="font-semibold text-slate-900">{{ $invoice->tenant_name ?? 'N/A' }}</div>
                            @if($invoice->tenant_domain)
                                <div class="text-[10px] text-slate-400 font-mono">{{ $invoice->tenant_domain }}</div>
                            @endif
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-purple-50 text-purple-700 uppercase border border-purple-100">
                                {{ $invoice->plan_name ?? 'Standard' }}
                            </span>
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap text-right font-mono font-bold text-slate-900">
                            {{ number_format($invoice->total_amount, 2) }} <span class="text-[9px] text-slate-400 font-normal">BDT</span>
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap text-right font-mono font-bold text-emerald-600">
                            {{ number_format($invoice->paid_amount, 2) }}
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap text-right font-mono font-bold text-rose-600">
                            {{ number_format($invoice->due_amount, 2) }}
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap">
                            @if($invoice->isPaid())
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Paid</span>
                            @elseif($invoice->status === 'partial')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Partial</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Pending</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap font-mono text-slate-500 text-[11px]">
                            {{ $invoice->invoice_date->format('M d, Y') }}
                        </td>
                        <td class="py-2.5 px-4 whitespace-nowrap text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('super-admin.invoices.show', $invoice->id) }}" 
                                   class="p-1 rounded-md border border-slate-200 text-slate-600 hover:text-orange-600 hover:bg-orange-50 transition"
                                   title="Inspect Invoice">
                                    <i class="fas fa-eye text-xs"></i>
                                </a>
                                <a href="{{ route('super-admin.invoices.print', $invoice->id) }}" target="_blank"
                                   class="p-1 rounded-md border border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 transition"
                                   title="Print Invoice Receipt">
                                    <i class="fas fa-print text-xs"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-8 text-center text-slate-400 text-xs">
                            <i class="fas fa-file-invoice text-2xl mb-1 text-slate-300 block"></i>
                            No invoices recorded yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $invoices->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

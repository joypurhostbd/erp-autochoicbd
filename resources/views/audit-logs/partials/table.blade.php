<div class="px-6 py-3.5 bg-gray-50/80 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
    <div>
        Showing <span class="font-semibold text-gray-700">{{ $auditLogs->firstItem() ?? 0 }}</span>
        to <span class="font-semibold text-gray-700">{{ $auditLogs->lastItem() ?? 0 }}</span>
        of <span class="font-semibold text-gray-700">{{ number_format($auditLogs->total()) }}</span> audit entries
    </div>
    <div class="flex items-center gap-2">
        <span class="inline-flex items-center px-2 py-0.5 rounded text-gray-600 bg-gray-200/60 font-mono">Page {{ $auditLogs->currentPage() }} of {{ $auditLogs->lastPage() ?: 1 }}</span>
    </div>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-left">
        <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
            <tr>
                <th scope="col" class="px-6 py-4 text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-clock mr-1.5 text-gray-400"></i> Timestamp
                </th>
                <th scope="col" class="px-6 py-4 text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-user-shield mr-1.5 text-gray-400"></i> Actor
                </th>
                <th scope="col" class="px-6 py-4 text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-bolt mr-1.5 text-gray-400"></i> Action
                </th>
                <th scope="col" class="px-6 py-4 text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-cube mr-1.5 text-gray-400"></i> Entity
                </th>
                <th scope="col" class="px-6 py-4 text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-align-left mr-1.5 text-gray-400"></i> Activity Description
                </th>
                <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-flag mr-1.5 text-gray-400"></i> Status
                </th>
                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <i class="fas fa-eye mr-1.5 text-gray-400"></i> Details
                </th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-100">
            @forelse($auditLogs as $log)
            <tr class="hover:bg-slate-50/70 transition-colors">
                {{-- When / Timestamp --}}
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="text-sm font-semibold text-gray-900" title="{{ $log->created_at?->format('Y-m-d H:i:s') }}">
                        {{ $log->created_at?->format('M j, Y') }}
                    </span>
                    <span class="block text-xs text-gray-500 font-mono mt-0.5">{{ $log->created_at?->format('h:i:s A') }}</span>
                </td>

                {{-- Who / Actor --}}
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs">
                            @if($log->user)
                                {{ strtoupper(substr($log->user->name, 0, 2)) }}
                            @else
                                <i class="fas fa-server text-xs"></i>
                            @endif
                        </div>
                        <div class="ml-3">
                            <span class="text-sm font-medium text-gray-900">{{ $log->user?->name ?? ($log->user_id === 'system' ? 'System Process' : 'User #' . $log->user_id) }}</span>
                            @if($log->ip_address)
                            <span class="block text-xs text-gray-400 font-mono">{{ $log->ip_address }}</span>
                            @endif
                        </div>
                    </div>
                </td>

                {{-- What / Action --}}
                <td class="px-6 py-4 whitespace-nowrap">
                    @php
                        $actionBadge = match($log->action) {
                            'create' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/60',
                            'update' => 'bg-sky-50 text-sky-700 border border-sky-200/60',
                            'delete' => 'bg-rose-50 text-rose-700 border border-rose-200/60',
                            'login' => 'bg-purple-50 text-purple-700 border border-purple-200/60',
                            'logout' => 'bg-slate-100 text-slate-700 border border-slate-200',
                            'login_failed' => 'bg-red-50 text-red-700 border border-red-200 font-semibold',
                            'export', 'import', 'download' => 'bg-amber-50 text-amber-700 border border-amber-200/60',
                            'approve', 'reject', 'cancel', 'refund', 'pin_override' => 'bg-indigo-50 text-indigo-700 border border-indigo-200/60',
                            default => 'bg-gray-50 text-gray-700 border border-gray-200',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $actionBadge }}">
                        {{ $actions[$log->action] ?? ucfirst(str_replace('_', ' ', $log->action)) }}
                    </span>
                </td>

                {{-- Entity / Model --}}
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                    @if($log->model_type)
                        <div class="flex items-center gap-1.5">
                            <span class="font-semibold text-gray-900">{{ class_basename($log->model_type) }}</span>
                            @if($log->model_id)
                                <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 font-mono text-xs">#{{ $log->model_id }}</span>
                            @endif
                        </div>
                    @else
                        <span class="text-gray-400 italic">Global / System</span>
                    @endif
                </td>

                {{-- Description --}}
                <td class="px-6 py-4 text-sm text-gray-600 max-w-sm">
                    <span class="line-clamp-2" title="{{ $log->description }}">{{ $log->description ?? '—' }}</span>
                </td>

                {{-- Status --}}
                <td class="px-6 py-4 whitespace-nowrap text-center">
                    @php
                        $statusBadge = match($log->status) {
                            'success' => 'bg-emerald-100 text-emerald-800',
                            'error' => 'bg-rose-100 text-rose-800',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadge }}">
                        {{ ucfirst($log->status) }}
                    </span>
                </td>

                {{-- Actions --}}
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <a href="{{ route('audit-logs.show', $log->id) }}" class="inline-flex items-center px-3 py-1 rounded-lg bg-orange-50 text-orange-600 hover:bg-orange-100 hover:text-orange-700 transition-colors text-xs font-semibold">
                        <i class="fas fa-search-plus mr-1.5"></i> Inspect
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-16 text-center text-gray-500">
                    <div class="w-16 h-16 rounded-2xl bg-gray-50 text-gray-300 flex items-center justify-center mx-auto mb-3 text-2xl">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <p class="text-base font-semibold text-gray-700">No audit logs found</p>
                    <p class="text-xs text-gray-400 mt-1">Try resetting filters or adjusting search parameters.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>


@php
    $levelColors = [
        0 => ['bg' => 'bg-white', 'border' => 'border-gray-200', 'shadow' => 'shadow-sm'],
        1 => ['bg' => 'bg-slate-50/70', 'border' => 'border-slate-200', 'shadow' => 'shadow-none'],
        2 => ['bg' => 'bg-slate-100/70', 'border' => 'border-slate-300', 'shadow' => 'shadow-none'],
    ];
    $color = $levelColors[$level] ?? $levelColors[2];
    $marginLeft = $level * 3.5;
@endphp

<div class="border {{ $color['border'] }} rounded-xl {{ $color['bg'] }} {{ $color['shadow'] }} p-4.5 hover:border-gray-300 transition-all" style="margin-left: {{ $marginLeft }}rem;">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                @if($level > 0)
                    <i class="fas fa-level-down-alt fa-rotate-270 text-slate-400 text-xs"></i>
                @endif
                <span class="font-mono text-xs font-bold text-slate-700 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded">{{ $group->code }}</span>
                <h3 class="text-base font-bold text-gray-900 truncate">{{ $group->name }}</h3>
                
                @if($group->is_system)
                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 rounded-md">
                        <i class="fas fa-shield-alt mr-1 text-[10px]"></i>System
                    </span>
                @endif
                
                @if(!$group->is_active)
                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 rounded-md">
                        <i class="fas fa-times-circle mr-1 text-[10px]"></i>Inactive
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md">
                        <i class="fas fa-check-circle mr-1 text-[10px]"></i>Active
                    </span>
                @endif
            </div>
            
            @if($group->description)
                <p class="text-xs text-gray-600 mb-3">{{ $group->description }}</p>
            @endif
            
            <div class="flex flex-wrap items-center gap-4 text-xs text-gray-600">
                <div class="flex items-center">
                    <i class="fas fa-book mr-1.5 text-orange-600"></i>
                    <span class="font-semibold text-gray-900">{{ $group->ledgerAccounts->count() }}</span>
                    <span class="ml-1">Ledger Account(s)</span>
                </div>
                
                @if($group->children->count() > 0)
                    <div class="flex items-center">
                        <i class="fas fa-folder mr-1.5 text-blue-600"></i>
                        <span class="font-semibold text-gray-900">{{ $group->children->count() }}</span>
                        <span class="ml-1">Sub-Group(s)</span>
                    </div>
                @endif
                
                @if($group->parent)
                    <div class="flex items-center">
                        <i class="fas fa-level-up-alt mr-1.5 text-purple-600"></i>
                        <span>Parent: <span class="font-semibold text-gray-900">{{ $group->parent->name }}</span></span>
                    </div>
                @endif
                
                <div class="flex items-center text-gray-500">
                    <i class="fas fa-sort-numeric-up mr-1.5 text-gray-400"></i>
                    <span>Order: <span class="font-semibold text-gray-700">{{ $group->sort_order }}</span></span>
                </div>
            </div>
        </div>
        
        <div class="flex items-center space-x-1.5 flex-shrink-0">
            @if($group->ledgerAccounts->count() > 0)
                <a href="{{ route('ledger-accounts.index') }}?group={{ $group->id }}" class="px-2.5 py-1.5 text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-100 transition-colors" title="View Ledger Accounts">
                    <i class="fas fa-eye mr-1"></i>Accounts
                </a>
            @endif
            
            @if(!$group->is_system)
                <form id="toggle-form-{{ $group->id }}" action="{{ route('account-groups.toggle-status', $group) }}" method="POST" class="inline">
                    @csrf
                    <button type="button" onclick="toggleStatus({{ $group->id }})" class="px-2.5 py-1.5 text-xs font-medium {{ $group->is_active ? 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }} rounded-lg transition-colors" title="{{ $group->is_active ? 'Deactivate' : 'Activate' }}">
                        <i class="fas {{ $group->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                    </button>
                </form>
                
                <a href="{{ route('account-groups.edit', $group) }}" class="px-2.5 py-1.5 text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200 rounded-lg hover:bg-slate-100 transition-colors" title="Edit">
                    <i class="fas fa-edit"></i>
                </a>
                
                @if($group->ledgerAccounts->count() == 0 && $group->children->count() == 0)
                    <form action="{{ route('account-groups.destroy', $group) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this account group? This action cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-2.5 py-1.5 text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200 rounded-lg hover:bg-rose-100 transition-colors" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                @else
                    <button disabled class="px-2.5 py-1.5 text-xs font-medium bg-gray-100 text-gray-400 border border-gray-200 rounded-lg cursor-not-allowed" title="Cannot delete: Has accounts or sub-groups">
                        <i class="fas fa-trash"></i>
                    </button>
                @endif
            @else
                <span class="px-2.5 py-1.5 text-xs font-medium bg-gray-100 text-gray-400 border border-gray-200 rounded-lg cursor-not-allowed" title="System groups cannot be modified">
                    <i class="fas fa-lock"></i>
                </span>
            @endif
        </div>
    </div>
    
    @if($group->children->count() > 0)
        <div class="mt-4 pt-4 border-t {{ $color['border'] }}">
            <div class="space-y-3">
                @foreach($group->children as $child)
                    @include('accounting.account-groups.partials.group-card', ['group' => $child, 'level' => $level + 1])
                @endforeach
            </div>
        </div>
    @endif
</div>


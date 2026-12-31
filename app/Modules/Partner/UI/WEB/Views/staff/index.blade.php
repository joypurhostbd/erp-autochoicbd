@extends('partner::layouts.partner')

@section('title', 'Staff Management')

@section('content')
<div class="space-y-6" x-data="{ addModalOpen: false, editModalOpen: false, editUser: {} }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Team and Staff Access</h1>
            <p class="text-xs text-slate-500 mt-1">Manage team members, assign scoped organizational roles, and delegate client support.</p>
        </div>
        <button type="button" @click="addModalOpen = true" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 active:brightness-95 transition-all self-start cursor-pointer" style="background-color: var(--partner-primary)">
            <i class="fas fa-user-plus"></i>
            <span>Add Staff Member</span>
        </button>
    </div>

    <!-- Staff Table Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Staff Member</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Created Date</th>
                        <th class="py-3.5 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($staffMembers as $member)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color: var(--partner-primary)">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 text-sm flex items-center gap-2">
                                            <span>{{ $member->name }}</span>
                                            @if($member->id === $currentStaff->id)
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700">You</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-400">{{ $member->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $roleBadgeColor = match($member->role->value ?? '') {
                                        'partner_owner' => 'bg-purple-50 text-purple-700 border-purple-200',
                                        'partner_admin' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'billing_manager' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'support_agent' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default => 'bg-slate-50 text-slate-700 border-slate-200'
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $roleBadgeColor }}">
                                    {{ $member->role->label() ?? $member->role->value }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($member->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                {{ $member->created_at ? $member->created_at->format('M d, Y') : 'N/A' }}
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" 
                                            @click="editUser = { id: {{ $member->id }}, name: '{{ addslashes($member->name) }}', email: '{{ addslashes($member->email) }}', role: '{{ $member->role->value }}', is_active: {{ $member->is_active ? 'true' : 'false' }} }; editModalOpen = true"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer">
                                        <i class="fas fa-pencil mr-1"></i> Edit
                                    </button>

                                    @if($member->id !== $currentStaff->id)
                                        <form method="POST" action="{{ route('partner.staff.destroy', $member->id) }}" onsubmit="return confirm('Are you sure you want to remove this staff member?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <i class="fas fa-users text-3xl mb-3 block text-slate-300"></i>
                                <span class="text-sm font-semibold">No staff members found.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Staff Modal -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.away="addModalOpen = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-5 border border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Add New Staff Member</h3>
                <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('partner.staff.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                    <input type="text" name="name" required class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2" placeholder="Jane Doe">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                    <input type="email" name="email" required class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2" placeholder="jane@partner.com">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" required minlength="8" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2" placeholder="Minimum 8 characters">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Staff Role</label>
                    <select name="role" required class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2">
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 cursor-pointer" style="background-color: var(--partner-primary)">Create Staff</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.away="editModalOpen = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-5 border border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Edit Staff Member</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>
            <form :action="'{{ url('partner/staff') }}/' + editUser.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                    <input type="text" name="name" x-model="editUser.name" required class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                    <input type="email" name="email" x-model="editUser.email" required class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Password <span class="font-normal text-slate-400">(leave blank to keep current)</span></label>
                    <input type="password" name="password" minlength="8" class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2" placeholder="••••••••">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Staff Role</label>
                    <select name="role" x-model="editUser.role" required class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 px-3 py-2">
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input type="checkbox" name="is_active" value="1" :checked="editUser.is_active" class="rounded border-slate-300 text-blue-600 shadow-xs focus:ring-blue-500">
                        <span class="text-xs font-semibold text-slate-700">Account is Active</span>
                    </label>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 cursor-pointer" style="background-color: var(--partner-primary)">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Employees')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Employee Management</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your staff and employees</p>
        </div>
        <div class="flex items-center gap-3">
            @if(auth()->user()?->hasPermission('employees.manage'))
            <a href="{{ route('commissions.index') }}" class="inline-flex items-center px-4 py-2.5 border border-orange-300 rounded-lg text-base font-medium text-orange-700 bg-white hover:bg-orange-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                <i class="fas fa-coins w-5 h-5 mr-2 text-orange-500"></i>
                Commissions
            </a>
            @endif
            <a href="{{ route('employees.create') }}" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Add Employee
            </a>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-green-900">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-red-900">{{ session('error') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Filters Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <form method="GET" action="{{ route('employees.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" 
                        placeholder="Search by name, ID, email..." 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
                <div>
                    <label for="department" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-building mr-1 text-gray-400"></i>Department
                    </label>
                    <input type="text" name="department" id="department" value="{{ request('department') }}" 
                        placeholder="Filter by department" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-info-circle mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="status" id="status" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Statuses</option>
                        @foreach(\App\Modules\Hr\Models\Employee::getStatuses() as $key => $label)
                            <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end space-x-2">
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <a href="{{ route('employees.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times-circle mr-2"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Employees Table Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Photo</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Employee</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Employee ID</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Position</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Department</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Contact</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($employees as $employee)
                    <tr class="hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($employee->photo)
                                <img src="{{ url('/storage/' . $employee->photo) }}" 
                                     alt="{{ $employee->full_name }}"
                                     class="w-12 h-12 object-cover rounded-full border-2 border-gray-300"
                                     onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMTIiIGN5PSIxMiIgcj0iMTIiIGZpbGw9IiNFNUU3RUIiLz4KPHBhdGggZD0iTTEyIDguNUMxMy4zODA3IDguNSAxNC41IDkuNjE5MjkgMTQuNSAxMUwxNC41IDEyQzE0LjUgMTMuMzgwNyAxMy4zODA3IDE0LjUgMTIgMTQuNUMxMC42MTkzIDE0LjUgOS41IDEzLjM4MDcgOS41IDEyTDkuNSAxMUM5LjUgOS42MTkyOSAxMC42MTkzIDguNSAxMiA4LjVaIiBmaWxsPSIjOUI5QkE1Ii8+Cjwvc3ZnPgo=';">
                            @else
                                <div class="w-12 h-12 bg-gradient-to-r from-orange-400 to-orange-500 rounded-full border-2 border-gray-300 flex items-center justify-center text-white font-semibold text-lg">
                                    {{ strtoupper(substr($employee->first_name ?? 'E', 0, 1)) }}{{ strtoupper(substr($employee->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-1.5">
                                <span class="text-sm font-medium text-gray-900">{{ $employee->full_name }}</span>
                                @if($employee->user)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800" title="System User Login Active ({{ $employee->user->email }})">
                                        <i class="fas fa-user-check mr-1 text-[9px]"></i> User
                                    </span>
                                @endif
                            </div>
                            @if($employee->email)
                                <div class="text-xs text-gray-500">{{ $employee->email }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500 font-mono">{{ $employee->employee_id }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900 font-medium">{{ $employee->resolved_position }}</div>
                            @if($employee->user && $employee->user->roles->isNotEmpty())
                                <div class="text-[11px] text-blue-600 flex items-center mt-0.5">
                                    <i class="fas fa-shield-alt mr-1 text-[10px]"></i> Role: {{ $employee->user->roles->first()->name }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">{{ $employee->department ?? 'N/A' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">
                                @if($employee->phone)
                                    <i class="fas fa-phone text-xs mr-1"></i>{{ $employee->phone }}
                                @else
                                    N/A
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $employee->status === 'active' ? 'bg-green-100 text-green-800' : 
                                    ($employee->status === 'on_leave' ? 'bg-yellow-100 text-yellow-800' : 
                                    ($employee->status === 'terminated' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) }}">
                                <i class="fas {{ $employee->status === 'active' ? 'fa-check-circle' : ($employee->status === 'on_leave' ? 'fa-clock' : 'fa-times-circle') }} mr-1"></i>
                                {{ \App\Modules\Hr\Models\Employee::getStatuses()[$employee->status] ?? ucfirst($employee->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="{{ route('employees.show', $employee->id) }}" class="text-blue-600 hover:text-blue-900 mr-3" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('employees.activity-log', $employee->id) }}" class="text-gray-600 hover:text-gray-900 mr-3" title="Activity log">
                                <i class="fas fa-history"></i>
                            </a>
                            <a href="{{ route('employees.edit', $employee->id) }}" class="text-orange-600 hover:text-orange-900 mr-3" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" onclick="showDeleteConfirm({{ $employee->id }}, '{{ addslashes($employee->full_name) }}')" class="text-red-600 hover:text-red-900" title="Delete">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                            <div class="flex flex-col items-center py-8">
                                <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                <p class="text-lg font-medium text-gray-900">No employees found</p>
                                <p class="text-sm text-gray-500 mt-1">Get started by adding new employees</p>
                                <a href="{{ route('employees.create') }}" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                                    <i class="fas fa-plus-circle mr-2"></i> Add Employee
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $employees->appends(request()->query())->links() }}
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center">
        <div id="deleteConfirmOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm transition-opacity animate-fade-in"></div>
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl text-left overflow-hidden transform transition-all animate-slide-up">
            <div class="bg-gradient-to-r from-red-50 to-orange-50 border-l-4 border-red-500 px-6 py-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-500 text-3xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-gray-900">Delete Employee</h3>
                        <p class="text-sm text-gray-600 mt-1">This action cannot be undone</p>
                    </div>
                </div>
            </div>
            <div class="bg-white px-6 py-5">
                <p class="text-sm text-gray-700 mb-4">
                    Are you sure you want to delete <strong id="deleteEmployeeName" class="text-gray-900"></strong>?
                </p>
                <p class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg p-3 mb-4">
                    <i class="fas fa-info-circle mr-2"></i>
                    This will permanently delete the employee and all associated data.
                </p>
            </div>
            <div class="bg-gray-50 px-6 py-4 flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteConfirm()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-times mr-2"></i> Cancel
                </button>
                <form id="deleteEmployeeForm" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700">
                        <i class="fas fa-trash-alt mr-2"></i> Delete Employee
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showDeleteConfirm(employeeId, employeeName) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteEmployeeForm');
    const nameElement = document.getElementById('deleteEmployeeName');
    
    form.action = '{{ url("/") }}/employees/' + employeeId;
    nameElement.textContent = employeeName;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

document.getElementById('deleteConfirmOverlay').addEventListener('click', closeDeleteConfirm);
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDeleteConfirm();
});
</script>
@endsection


@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Automated Scheduled Reports</h1>
        <button onclick="document.getElementById('schedForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Schedule New Report</button>
    </div>

    <div id="schedForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('reports.scheduled.store') }}">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <input type="text" name="name" placeholder="Report Name *" required class="border rounded p-2">
                <select name="report_type" required class="border rounded p-2">
                    <option value="sales">Sales Report</option>
                    <option value="purchase">Purchase Report</option>
                    <option value="warehouse-stock">Warehouse Stock</option>
                    <option value="purchase-vs-sale">Purchase vs Sale</option>
                </select>
                <select name="frequency" class="border rounded p-2">
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                </select>
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Create Schedule</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Report Type</th>
                <th class="p-2 text-left">Frequency</th>
                <th class="p-2 text-left">Last Sent</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reports as $rep)
            <tr class="border-t">
                <td class="p-2 font-medium">{{ $rep->name }}</td>
                <td class="p-2 capitalize">{{ $rep->report_type }}</td>
                <td class="p-2 capitalize">{{ $rep->frequency }}</td>
                <td class="p-2">{{ $rep->last_sent_at ? $rep->last_sent_at->format('Y-m-d H:i') : 'Never' }}</td>
                <td class="p-2 text-center font-bold">{{ $rep->is_active ? 'Active' : 'Inactive' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('reports.scheduled.destroy', $rep) }}" class="inline" onsubmit="return confirm('Delete scheduled report?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 text-xs">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $reports->links() }}
</div>
@endsection

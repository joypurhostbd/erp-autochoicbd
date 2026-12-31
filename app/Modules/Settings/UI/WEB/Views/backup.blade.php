@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Backup & Restore</h1>

    <div class="flex gap-4 mb-6">
        <form method="POST" action="{{ route('settings.backup.create') }}">
            @csrf
            <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Create New Backup</button>
        </form>
    </div>

    <h2 class="font-bold mb-2">Available Backups</h2>
    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">File</th>
                <th class="p-2 text-left">Size</th>
                <th class="p-2 text-left">Date</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @php $backups = \App\Modules\Settings\Services\BackupRestoreService::listBackups(); @endphp
            @foreach($backups as $backup)
            <tr class="border-t">
                <td class="p-2">{{ $backup['name'] }}</td>
                <td class="p-2">{{ $backup['size'] }}</td>
                <td class="p-2">{{ $backup['date'] }}</td>
                <td class="p-2">
                    <a href="{{ route('settings.backup.download', $backup['file']) }}" class="text-blue-600 mr-2">Download</a>
                    <form method="POST" action="{{ route('settings.backup.restore') }}" class="inline" onsubmit="return confirm('Restore this backup? This will overwrite current data.')">
                        @csrf
                        <input type="hidden" name="file" value="{{ $backup['path'] }}">
                        <button class="text-orange-600">Restore</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

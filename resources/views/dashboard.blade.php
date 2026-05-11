<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tickets API · Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 p-6 font-sans">
    <div class="max-w-6xl mx-auto space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Tickets API — Dashboard</h1>
                <p class="text-slate-500 text-sm">Live Data · {{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </header>

        {{-- Top counters --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="text-sm text-slate-500">Total tickets</div>
                <div class="text-4xl font-bold mt-1">{{ $stats['tickets_total'] }}</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="text-sm text-slate-500">Total devices</div>
                <div class="text-4xl font-bold mt-1">{{ $stats['devices_total'] }}</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="text-sm text-slate-500">Log events</div>
                <div class="text-4xl font-bold mt-1">{{ \App\Models\ActivityLog::count() }}</div>
            </div>
        </div>

        {{-- Tickets breakdown --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h2 class="font-semibold mb-3">Tickets by status</h2>
                @foreach($stats['tickets_by_status'] as $status => $total)
                    <div class="flex justify-between py-1 border-b last:border-0">
                        <span class="capitalize">{{ str_replace('_', ' ', $status) }}</span>
                        <span class="font-mono">{{ $total }}</span>
                    </div>
                @endforeach
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h2 class="font-semibold mb-3">Tickets by priority</h2>
                @foreach($stats['tickets_by_priority'] as $priority => $total)
                    <div class="flex justify-between py-1 border-b last:border-0">
                        <span class="capitalize">{{ $priority }}</span>
                        <span class="font-mono">{{ $total }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Devices breakdown --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h2 class="font-semibold mb-3">Devices by status</h2>
                @foreach($stats['devices_by_status'] as $status => $total)
                    <div class="flex justify-between py-1 border-b last:border-0">
                        <span class="capitalize">{{ str_replace('_', ' ', $status) }}</span>
                        <span class="font-mono">{{ $total }}</span>
                    </div>
                @endforeach
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h2 class="font-semibold mb-3">Devices by type</h2>
                @foreach($stats['devices_by_type'] as $type => $total)
                    <div class="flex justify-between py-1 border-b last:border-0">
                        <span class="capitalize">{{ $type }}</span>
                        <span class="font-mono">{{ $total }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Top actions --}}
        <div class="bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold mb-3">Frequent actions</h2>
            @foreach($stats['activity_top_actions'] as $action => $total)
                <div class="flex items-center gap-3 py-1">
                    <code class="text-sm text-slate-600 w-48">{{ $action }}</code>
                    <div class="flex-1 bg-slate-100 rounded h-3 overflow-hidden">
                        <div class="bg-indigo-500 h-full"
                             style="width: {{ min(100, ($total / max(1, $stats['activity_top_actions']->max())) * 100) }}%"></div>
                    </div>
                    <span class="font-mono text-sm w-8 text-right">{{ $total }}</span>
                </div>
            @endforeach
        </div>

        {{-- Recent activity --}}
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <h2 class="font-semibold p-5 pb-3">Recent Activity</h2>
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr class="text-left text-slate-500">
                        <th class="px-5 py-2">When</th>
                        <th class="px-5 py-2">Action</th>
                        <th class="px-5 py-2">User</th>
                        <th class="px-5 py-2">Description</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stats['activity_recent'] as $log)
                        <tr class="border-t">
                            <td class="px-5 py-2 text-slate-500">{{ $log->created_at->diffForHumans() }}</td>
                            <td class="px-5 py-2"><code>{{ $log->action }}</code></td>
                            <td class="px-5 py-2">{{ $log->user?->email ?? '—' }}</td>
                            <td class="px-5 py-2 text-slate-600">{{ $log->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="text-xs text-slate-400 text-center pt-4">
            Tickets API · live data from SQL server
        </p>
    </div>
</body>
</html>
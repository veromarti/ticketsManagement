<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'tickets_total'       => Ticket::count(),
            'tickets_by_status'   => Ticket::select('status', DB::raw('count(*) as total'))
                                            ->groupBy('status')->pluck('total', 'status'),
            'tickets_by_priority' => Ticket::select('priority', DB::raw('count(*) as total'))
                                            ->groupBy('priority')->pluck('total', 'priority'),

            'devices_total'       => Device::count(),
            'devices_by_status'   => Device::select('status', DB::raw('count(*) as total'))
                                            ->groupBy('status')->pluck('total', 'status'),
            'devices_by_type'     => Device::select('type', DB::raw('count(*) as total'))
                                            ->groupBy('type')->pluck('total', 'type'),

            'activity_recent'     => ActivityLog::with('user:id,name,email')
                                            ->latest()->limit(20)->get(),
            'activity_top_actions'=> ActivityLog::select('action', DB::raw('count(*) as total'))
                                            ->groupBy('action')->orderByDesc('total')
                                            ->limit(8)->pluck('total', 'action'),
        ];

        return view('dashboard', compact('stats'));
    }
}
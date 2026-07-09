<?php

namespace App\Livewire;

use App\Models\PlannerRun;
use App\Models\Trip;
use App\Models\TripFeedback;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AdminDashboard extends Component
{
    public function getStatsProperty(): array
    {
        $total = PlannerRun::count();
        $success = PlannerRun::where('status', 'success')->count();
        $failed = PlannerRun::where('status', 'failed')->count();
        $generating = PlannerRun::where('status', 'generating')->count();

        return [
            'total_runs' => $total,
            'success' => $success,
            'failed' => $failed,
            'generating' => $generating,
            'success_rate' => $total ? round($success / $total * 100) : 0,
            'avg_latency' => (int) PlannerRun::where('status', 'success')->avg('latency_ms'),
            'total_trips' => Trip::count(),
            'total_feedback' => TripFeedback::count(),
            'avg_score' => TripFeedback::avg('score') ? round((float) TripFeedback::avg('score'), 1) : null,
            'destinations' => Trip::query()
                ->whereNotNull('destination')
                ->select('destination', DB::raw('count(*) as cnt'))
                ->groupBy('destination')
                ->orderByDesc('cnt')
                ->limit(10)
                ->get(),
        ];
    }

    public function render()
    {
        return view('livewire.admin-dashboard');
    }
}

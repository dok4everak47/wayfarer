<?php

namespace App\Livewire;

use App\Models\PlannerRun;
use App\Models\TripFeedback;
use Livewire\Component;

class AdminRuns extends Component
{
    public function getFailedRunsProperty()
    {
        return PlannerRun::with('trip')->where('status', 'failed')->latest()->get();
    }

    public function getFeedbacksProperty()
    {
        return TripFeedback::with('trip')->latest()->get();
    }

    public function render()
    {
        return view('livewire.admin-runs');
    }
}

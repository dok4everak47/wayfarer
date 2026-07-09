<?php

namespace App\Livewire;

use App\Models\Trip;
use Illuminate\Support\Facades\App;
use Livewire\Component;

class HistoryList extends Component
{
    public string $errorMessage = '';

    public function regenerate(int $tripId)
    {
        $this->errorMessage = '';
        $source = Trip::find($tripId);
        if (! $source) {
            $this->errorMessage = '未找到该行程。';

            return;
        }

        // Only the owner (or admin) can regenerate.
        if ($source->user_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            $this->errorMessage = '无权操作此行程。';

            return;
        }

        $constraints = array_filter([
            'destination' => $source->destination,
            'start_date' => $source->start_date?->format('Y-m-d'),
            'end_date' => $source->end_date?->format('Y-m-d'),
            'budget' => $source->budget_total ? (float) $source->budget_total : null,
            'pace' => $source->pace,
        ]) + (array) ($source->constraints ?? []);

        $constraints['user_id'] = auth()->id();

        $prompt = $source->destination
            ? "根据以下约束重新规划一次前往 {$source->destination} 的旅行。"
            : '根据以下约束重新规划一次旅行。';

        $run = \App\Models\PlannerRun::create([
            'trip_id' => $source->id,
            'provider' => (string) config('agent.llm.provider', 'deepseek'),
            'status' => 'generating',
        ]);

        \App\Jobs\GenerateTripJob::dispatch($run->id, $prompt, $constraints, $source->id);

        // Open the source trip's detail page; it will poll the run and swap
        // in the regenerated plan when ready.
        return $this->redirect('/trips/'.$source->id.'?run='.$run->id);
    }

    public function getTripsProperty()
    {
        $query = Trip::with('days')->latest('id');
        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        return $query->get();
    }

    public function render()
    {
        return view('livewire.history-list');
    }
}

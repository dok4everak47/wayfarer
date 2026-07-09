<?php

namespace App\Livewire;

use App\Jobs\GenerateTripJob;
use App\Models\Trip;
use App\Models\TripFeedback;
use Livewire\Attributes\Url;
use Livewire\Component;

class TripView extends Component
{
    public ?int $tripId = null;

    // Async regeneration handle (mirrors PlanTrip's submit flow).
    #[Url]
    public ?int $runId = null;
    public string $runStatus = 'idle'; // idle|generating|success|failed

    public string $errorMessage = '';

    // Feedback form
    public ?int $feedbackScore = null;
    public string $feedbackComment = '';
    public string $feedbackMessage = '';

    public function mount(?int $tripId = null): void
    {
        $this->tripId = $tripId;
        // A ?run=N param means a regeneration was kicked off elsewhere
        // (e.g. history page) and we should show + poll its progress.
        if ($this->runId) {
            $this->runStatus = 'generating';
        }
    }

    /** Re-run planning for this trip using its stored constraints (async). */
    public function regenerate(int $tripId): void
    {
        $this->errorMessage = '';
        $source = Trip::find($tripId);
        if (! $source) {
            $this->errorMessage = '未找到该行程。';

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

        $this->runId = $run->id;
        $this->runStatus = 'generating';

        // sync queue runs this inline; on failure PlanRunner already marks the
        // run failed, so catch and surface the message instead of 500-ing.
        try {
            GenerateTripJob::dispatch($run->id, $prompt, $constraints, $source->id);
        } catch (\Throwable $e) {
            $run->refresh();
            $this->errorMessage = $run->error_message ?: '重新生成失败，请稍后重试。';
            $this->runStatus = 'failed';

            return;
        }
    }

    /** Polled by the UI while regeneration is in flight. */
    public function pollRun(): void
    {
        if (! $this->runId || $this->runStatus !== 'generating') {
            return;
        }
        $run = \App\Models\PlannerRun::find($this->runId);
        if (! $run) {
            return;
        }
        $this->runStatus = $run->status;
        if ($run->status === 'success' && $run->trip_id) {
            $this->tripId = $run->trip_id;
            $this->feedbackScore = null;
            $this->feedbackComment = '';
            $this->feedbackMessage = '';
            $this->dispatch('trip:created', id: $run->trip_id);
        } elseif ($run->status === 'failed') {
            $this->errorMessage = $run->error_message ?: '重新生成失败，请重试。';
        }
    }

    public function setScore(int $value): void
    {
        $this->feedbackScore = $value;
        $this->feedbackMessage = '';
    }

    public function submitFeedback(): void
    {
        if (! $this->tripId) {
            return;
        }
        if ($this->feedbackScore === null || $this->feedbackScore < 1 || $this->feedbackScore > 5) {
            $this->feedbackMessage = '请先选择 1–5 星的评分。';

            return;
        }

        TripFeedback::create([
            'trip_id' => $this->tripId,
            'user_id' => auth()->id(),
            'score' => $this->feedbackScore,
            'comment' => $this->feedbackComment !== '' ? $this->feedbackComment : null,
        ]);

        $this->feedbackMessage = '感谢反馈，已提交！';
        $this->feedbackScore = null;
        $this->feedbackComment = '';
    }

    public function getTripProperty(): ?Trip
    {
        return $this->tripId ? Trip::with('days.items')->find($this->tripId) : null;
    }

    public function render()
    {
        return view('livewire.trip-view', [
            'trip' => $this->trip,
            'typeIcon' => [
                'flight' => '✈',
                'hotel' => '🏨',
                'poi' => '📍',
                'transit' => '🚆',
                'meal' => '🍽',
                'buffer' => '☕',
            ],
            'typeLabel' => [
                'item' => [
                    'flight' => '航班',
                    'hotel' => '住宿',
                    'poi' => '景点',
                    'transit' => '交通',
                    'meal' => '餐饮',
                    'buffer' => '休息',
                    'lodging' => '住宿',
                    'activity' => '活动',
                ],
                'status' => [
                    'draft' => '草稿',
                    'reviewing' => '审核中',
                    'locked' => '已锁定',
                    'exported' => '已导出',
                ],
            ],
        ]);
    }
}

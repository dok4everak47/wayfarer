<?php

namespace App\Livewire;

use App\Jobs\GenerateTripJob;
use App\Models\Trip;
use Illuminate\Support\Facades\App;
use Livewire\Attributes\Url;
use Livewire\Component;

class PlanTrip extends Component
{
    // Natural-language request
    public string $prompt = '';

    // Structured fields (optional — combined with the NL prompt)
    public string $destination = '';
    public string $startDate = '';
    public string $endDate = '';
    public ?string $budget = null;
    public int $travelers = 2;
    public string $pace = 'balanced'; // relaxed|balanced|packed
    public string $dietary = '';
    public string $origin = '';

    /** Travel-interest preference tags (multi-select). */
    public array $preferences = [];

    #[Url]
    public ?int $tripId = null;

    // Async generation handle: the UI polls the run for status.
    public ?int $runId = null;
    public string $runStatus = 'idle'; // idle|generating|success|failed
    public string $errorMessage = '';

    public function mount()
    {
        // ?trip=N opens a specific trip (e.g. from history page); else latest.
        if ($this->tripId === null) {
            $latest = Trip::where('user_id', auth()->id())->latest('id')->first();
            if ($latest) {
                $this->tripId = $latest->id;
            }
        }
    }

    public function submit()
    {
        $this->errorMessage = '';
        $this->runStatus = 'idle';

        // Nullable fields (e.g. $budget) must be treated as empty, not "filled".
        $filled = fn ($v) => $v !== null && $v !== '';
        $hasStructured = $filled($this->destination) || $filled($this->startDate)
            || $filled($this->endDate) || $filled($this->budget) || $filled($this->dietary)
            || $filled($this->origin) || ! empty($this->preferences);

        if (trim($this->prompt) === '' && ! $hasStructured) {
            $this->errorMessage = '请用自然语言描述你的旅行，或填写结构化字段。';

            return;
        }

        $prompt = trim($this->prompt);
        if ($prompt === '' && $this->destination !== '') {
            $prompt = $this->defaultPrompt();
        }

        $structured = array_filter([
            'origin' => $this->origin !== '' ? $this->origin : null,
            'destination' => $this->destination !== '' ? $this->destination : null,
            'start_date' => $this->startDate !== '' ? $this->startDate : null,
            'end_date' => $this->endDate !== '' ? $this->endDate : null,
            'budget' => $this->budget !== '' ? (float) $this->budget : null,
            'travelers' => $this->travelers,
            'pace' => $this->pace,
            'dietary' => $this->dietary !== '' ? $this->dietary : null,
            'preferences' => ! empty($this->preferences) ? $this->preferences : null,
            'user_id' => auth()->id(),
        ]);

        // Create the run first so the UI can show "生成中" immediately, then
        // hand the heavy work to the queue. The web request returns at once.
        /** @var \App\Services\PlanRunner $runner */
        $runner = App::make(\App\Services\PlanRunner::class);
        $run = \App\Models\PlannerRun::create([
            'trip_id' => null,
            'provider' => (string) config('agent.llm.provider', 'deepseek'),
            'status' => 'generating',
        ]);

        $this->runId = $run->id;
        $this->runStatus = 'generating';

        // sync queue runs this inline; on failure PlanRunner already marks the
        // run failed, so catch and surface the message instead of 500-ing.
        try {
            GenerateTripJob::dispatch($run->id, $prompt, $structured);
        } catch (\Throwable $e) {
            $run->refresh();
            $this->errorMessage = $run->error_message ?: '生成失败，请稍后重试。';
            $this->runStatus = 'failed';

            return;
        }
    }

    /** Polled while the initial generation is in flight. */
    public function pollRun()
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
            $this->dispatch('trip:created', id: $run->trip_id);
        } elseif ($run->status === 'failed') {
            $this->errorMessage = $run->error_message ?: '生成失败，请重试。';
        }
    }

    public function openTrip(int $tripId)
    {
        $this->tripId = $tripId;
        $this->errorMessage = '';
        $this->runStatus = 'idle';
    }

    public function togglePreference(string $tag): void
    {
        if (in_array($tag, $this->preferences, true)) {
            $this->preferences = array_values(array_diff($this->preferences, [$tag]));
        } else {
            $this->preferences[] = $tag;
        }
    }

    public function preferenceOptions(): array
    {
        return ['美食', '历史文化', '自然风光', '购物', '亲子', '冒险', '休闲', '拍照打卡'];
    }

    protected function defaultPrompt(): string
    {
        $parts = [];
        if ($this->origin && $this->destination) {
            $parts[] = "从 {$this->origin} 前往 {$this->destination} 的旅行。";
        } elseif ($this->destination) {
            $parts[] = "规划一次前往 {$this->destination} 的旅行。";
        }
        if ($this->startDate && $this->endDate) {
            $parts[] = "日期：{$this->startDate} 至 {$this->endDate}。";
        }
        if ($this->budget) {
            $parts[] = "预算约 {$this->budget}。";
        }
        $parts[] = "出行人数：{$this->travelers}。";
        $parts[] = "节奏：{$this->pace}。";
        if ($this->dietary) {
            $parts[] = "饮食偏好：{$this->dietary}。";
        }
        if (! empty($this->preferences)) {
            $parts[] = '兴趣偏好：'.implode('、', $this->preferences).'。';
        }

        return implode(' ', $parts);
    }

    public function render()
    {
        return view('livewire.plan-trip', [
            'preferenceOptions' => $this->preferenceOptions(),
        ]);
    }
}

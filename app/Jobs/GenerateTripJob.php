<?php

namespace App\Jobs;

use App\Models\PlannerRun;
use App\Services\PlanRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Runs a plan generation in the background so the web request returns
 * immediately. The PlannerRun row (created by the caller) is the shared
 * handle the UI polls for status (generating -> success/failed).
 */
class GenerateTripJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $runId,
        public string $prompt,
        public array $structured = [],
        public ?int $sourceTripId = null,
    ) {}

    public function handle(PlanRunner $runner): void
    {
        $run = PlannerRun::find($this->runId);
        if (! $run) {
            return; // run was deleted before the worker picked this up
        }

        $runner->execute($run, $this->prompt, $this->structured, $this->sourceTripId);
    }
}

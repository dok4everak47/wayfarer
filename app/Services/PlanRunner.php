<?php

namespace App\Services;

use App\Models\PlannerRun;
use App\Models\Trip;
use Illuminate\Support\Facades\App;

/**
 * Runs the planning agent and records a planner_run row (status flow,
 * latency, error). Centralizes task-status logging so the agent stays
 * framework-agnostic (no DB/logging inside TripPlannerAgent).
 *
 * Two entry points:
 *  - run() / regenerate(): synchronous, create their own run and block.
 *  - execute(PlannerRun $run, ...): used by the queued job — drives the
 *    generation INTO an already-created run so the UI can poll its status.
 */
class PlanRunner
{
    /** Run a fresh plan from a prompt + structured constraints. */
    public function run(string $prompt, array $structured = []): Trip
    {
        $run = PlannerRun::create([
            'trip_id' => null,
            'provider' => (string) config('agent.llm.provider', 'deepseek'),
            'status' => 'generating',
        ]);

        return $this->execute($run, $prompt, $structured);
    }

    /** Regenerate a trip using its own stored constraints (P0: single-user). */
    public function regenerate(Trip $source): Trip
    {
        $constraints = array_filter([
            'destination' => $source->destination,
            'start_date' => $source->start_date?->format('Y-m-d'),
            'end_date' => $source->end_date?->format('Y-m-d'),
            'budget' => $source->budget_total ? (float) $source->budget_total : null,
            'pace' => $source->pace,
        ]) + (array) ($source->constraints ?? []);

        $prompt = $source->destination
            ? "根据以下约束重新规划一次前往 {$source->destination} 的旅行。"
            : '根据以下约束重新规划一次旅行。';

        $run = PlannerRun::create([
            'trip_id' => $source->id,
            'provider' => (string) config('agent.llm.provider', 'deepseek'),
            'status' => 'generating',
        ]);

        return $this->execute($run, $prompt, $constraints, $source->id);
    }

    /**
     * Drive the agent and write the result into $run. Made public so the
     * queued GenerateTripJob can reuse it with a run it was given.
     */
    public function execute(PlannerRun $run, string $prompt, array $structured, ?int $sourceTripId = null): Trip
    {
        // A full plan can take well over a minute (DeepSeek latency is ~40s per
        // LLM call, and the tool loop runs several rounds). Remove any PHP time
        // cap so the request can't die mid-generation, and keep running even if
        // the browser tab closes so the trip is still persisted.
        set_time_limit(0);
        ignore_user_abort(true);

        $start = microtime(true);
        try {
            /** @var TripPlannerAgent $agent */
            $agent = App::make(TripPlannerAgent::class);
            $trip = $agent->fromPrompt($prompt, null, $structured)->run();

            $run->update([
                'trip_id' => $trip->id,
                'status' => 'success',
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
            ]);

            return $trip;
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
            ]);
            throw $e;
        }
    }
}

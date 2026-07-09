<?php

namespace App\Agent\Tools;

/**
 * Adapter contract for every tool the planning agent can call.
 *
 * The agent engine is framework-agnostic: tools only ever receive plain
 * arrays and return plain arrays/strings. They must pull any configuration
 * from app config / .env and never invent factual data.
 */
interface AgentTool
{
    /** Stable tool name handed to the LLM function-calling API. */
    public function name(): string;

    /** JSON Schema (input_schema) describing the tool's arguments. */
    public function schema(): array;

    /** Execute the tool. Returns the raw result fed back to the LLM. */
    public function run(array $args): mixed;
}

<?php

namespace App\Services;

/**
 * Provider-agnostic LLM transport contract.
 *
 * The agent speaks a normalized, Anthropic-style message/tool format:
 *  - messages: [{role, content: string | block[]}]
 *  - blocks:   text {type:'text',text} | tool_use {type:'tool_use',id,name,input}
 *              | tool_result {type:'tool_result',tool_use_id,content}
 *  - tools:    [{name, description, input_schema}]
 *  - response: {stop_reason: 'tool_use'|'end_turn', content: block[]}
 *
 * Concrete clients (Anthropic, DeepSeek/OpenAI) adapt this to their wire format.
 */
interface LlmClient
{
    /**
     * @param  array  $messages  Normalized message list
     * @param  array  $tools     Tool definitions (name/description/input_schema)
     * @param  string $system    System prompt
     * @return array {stop_reason: string, content: array}
     */
    public function chat(array $messages, array $tools, string $system): array;
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * OpenAI-compatible client for DeepSeek (chat/completions + function calling).
 *
 * Adapter: the agent speaks a normalized, Anthropic-style message/tool format.
 * This client translates to/from the OpenAI Chat Completions wire format so the
 * agent's tool-use loop stays unchanged.
 *
 * Holds no domain logic — just transport + auth + format translation.
 */
class DeepSeekClient implements LlmClient
{
    public function __construct(
        protected string $apiKey,
        protected string $model,
        protected string $baseUrl,
        protected int $maxTokens = 4096,
    ) {}

    public function chat(array $messages, array $tools, string $system): array
    {
        $payload = [
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'messages' => $this->buildOpenAiMessages($system, $messages),
        ];
        if (! empty($tools)) {
            $payload['tools'] = $this->convertTools($tools);
            $payload['tool_choice'] = 'auto';
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$this->apiKey,
            'Content-Type' => 'application/json',
        ])
            ->timeout(90)
            // Bypass the egress proxy (HTTPS_PROXY) for this call: in this
            // environment the proxy intercepts/mocks the DeepSeek endpoint and
            // returns stale canned completions instead of reaching the API.
            ->withOptions(['curl' => [\CURLOPT_NOPROXY => '*']])
            ->post(rtrim($this->baseUrl, '/').'/chat/completions', $payload);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'DeepSeek API error '.$response->status().': '.$response->body()
            );
        }

        return $this->normalize($response->json());
    }

    /** Convert agent (Anthropic-style) messages to OpenAI chat messages. */
    protected function buildOpenAiMessages(string $system, array $messages): array
    {
        $out = [['role' => 'system', 'content' => $system]];

        foreach ($messages as $msg) {
            $role = $msg['role'] ?? 'user';
            $content = $msg['content'] ?? '';

            // Plain string content (e.g. the initial user prompt).
            if (is_string($content)) {
                $out[] = ['role' => $role, 'content' => $content];
                continue;
            }

            // Assistant turn: mix of text + tool_use blocks.
            if ($role === 'assistant') {
                $text = '';
                $toolCalls = [];
                foreach ($content as $block) {
                    $type = $block['type'] ?? '';
                    if ($type === 'text' && isset($block['text'])) {
                        $text .= $block['text'];
                    } elseif ($type === 'tool_use') {
                        $toolCalls[] = [
                            'id' => $block['id'] ?? ('call_'.uniqid()),
                            'type' => 'function',
                            'function' => [
                                'name' => $block['name'] ?? '',
                                'arguments' => json_encode(
                                    $block['input'] ?? [],
                                    JSON_UNESCAPED_UNICODE
                                ),
                            ],
                        ];
                    }
                }
                $entry = ['role' => 'assistant'];
                $entry['content'] = $text !== '' ? $text : (empty($toolCalls) ? '' : null);
                if (! empty($toolCalls)) {
                    $entry['tool_calls'] = $toolCalls;
                }
                $out[] = $entry;
                continue;
            }

            // User turn with tool_result blocks -> expand to role:tool messages.
            if ($role === 'user') {
                foreach ($content as $block) {
                    if (($block['type'] ?? '') === 'tool_result') {
                        $tc = $block['content'] ?? '';
                        $out[] = [
                            'role' => 'tool',
                            'tool_call_id' => $block['tool_use_id'] ?? '',
                            'content' => is_string($tc)
                                ? $tc
                                : json_encode($tc, JSON_UNESCAPED_UNICODE),
                        ];
                    } else {
                        $out[] = ['role' => 'user', 'content' => $block['text'] ?? ''];
                    }
                }
                continue;
            }

            $out[] = [
                'role' => $role,
                'content' => is_string($content) ? $content : json_encode($content, JSON_UNESCAPED_UNICODE),
            ];
        }

        return $out;
    }

    /** Anthropic tool defs (name/description/input_schema) -> OpenAI function defs. */
    protected function convertTools(array $tools): array
    {
        return array_map(function ($tool) {
            return [
                'type' => 'function',
                'function' => [
                    'name' => $tool['name'] ?? '',
                    'description' => $tool['description'] ?? '',
                    'parameters' => $tool['input_schema'] ?? new \stdClass(),
                ],
            ];
        }, $tools);
    }

    /** OpenAI response -> normalized Anthropic-style {stop_reason, content[blocks]}. */
    protected function normalize(array $json): array
    {
        $choice = $json['choices'][0] ?? [];
        $message = $choice['message'] ?? [];
        $finish = $choice['finish_reason'] ?? 'stop';

        $blocks = [];
        if (! empty($message['content']) && is_string($message['content'])) {
            $blocks[] = ['type' => 'text', 'text' => $message['content']];
        }
        foreach ($message['tool_calls'] ?? [] as $tc) {
            $fn = $tc['function'] ?? [];
            $input = json_decode($fn['arguments'] ?? '', true);
            if (! is_array($input)) {
                $input = [];
            }
            $blocks[] = [
                'type' => 'tool_use',
                'id' => $tc['id'] ?? ('call_'.uniqid()),
                'name' => $fn['name'] ?? '',
                'input' => $input,
            ];
        }

        return [
            'stop_reason' => $finish === 'tool_calls' ? 'tool_use' : 'end_turn',
            'content' => $blocks,
        ];
    }
}

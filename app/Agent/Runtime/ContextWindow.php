<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

final class ContextWindow
{
    /**
     * Converts stored messages into canonical LlmRequest messages.
     * The Anthropic raw content is only replayed for assistant messages produced by the same model.
     */
    public function toRequestMessages(array $rows, string $currentModel): array
    {
        $out = [];
        foreach ($rows as $row) {
            $content = $row['content'];
            if ($row['role'] === 'system_note') {
                $out[] = ['role' => 'user', 'content' => [['type' => 'text', 'text' => "[Summary of the earlier conversation]\n" . (is_array($content) ? ($content[0]['text'] ?? '') : $content)]]];
                continue;
            }
            if (!is_array($content) || $content === []) {
                continue;
            }
            $msg = ['role' => $row['role'], 'content' => $content];
            if ($row['role'] === 'assistant' && $row['provider_raw'] !== null && $row['model'] === $currentModel) {
                $msg['raw'] = $row['provider_raw'];
            }
            $out[] = $msg;
        }
        return $out;
    }

    public function estimateTokens(array $messages, string $system, array $tools): int
    {
        $chars = strlen($system) + strlen((string) json_encode($tools)) + strlen((string) json_encode($messages));
        return (int) ceil($chars / 3.5);
    }

    /** Plain-text transcript used as input to the rollover summary call. */
    public function transcript(array $rows): string
    {
        $lines = [];
        foreach ($rows as $row) {
            $content = $row['content'];
            if (!is_array($content)) {
                $lines[] = strtoupper($row['role']) . ': ' . $content;
                continue;
            }
            foreach ($content as $b) {
                $type = $b['type'] ?? '';
                if ($type === 'text') {
                    $lines[] = strtoupper($row['role']) . ': ' . $b['text'];
                } elseif ($type === 'tool_use') {
                    $lines[] = 'TOOL CALL ' . $b['name'] . ' ' . json_encode($b['input'], JSON_UNESCAPED_UNICODE);
                } elseif ($type === 'tool_result') {
                    $lines[] = 'TOOL RESULT: ' . mb_substr((string) $b['content'], 0, 600);
                }
            }
        }
        return implode("\n", $lines);
    }
}

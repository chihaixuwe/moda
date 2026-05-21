<?php

namespace App\AI\Communication;

class InterAgentProtocol
{
    public static function createMessage(string $fromAgent, string $toAgent, string $taskType, array $payload = [], string $priority = AgentMessage::PRIORITY_MEDIUM): AgentMessage
    {
        return AgentMessage::make($fromAgent, $toAgent, $taskType, $payload, $priority);
    }

    public static function validate(array $message): bool
    {
        return isset($message['from_agent'], $message['to_agent'], $message['task_type'], $message['payload']);
    }

    public static function normalize(array $message): array
    {
        return [
            'from_agent' => $message['from_agent'] ?? 'unknown',
            'to_agent' => $message['to_agent'] ?? 'unknown',
            'task_type' => $message['task_type'] ?? 'unknown',
            'payload' => $message['payload'] ?? [],
            'priority' => $message['priority'] ?? AgentMessage::PRIORITY_MEDIUM,
            'created_at' => $message['created_at'] ?? now()->toDateTimeString(),
        ];
    }
}

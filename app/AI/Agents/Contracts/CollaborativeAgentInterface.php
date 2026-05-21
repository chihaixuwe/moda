<?php

namespace App\AI\Agents\Contracts;

use App\AI\Agents\Core\AgentMessage;

interface CollaborativeAgentInterface extends AgentInterface
{
    public function sendMessage(string $toAgent, string $taskType, array $payload = []): AgentMessage;

    public function broadcastMessage(string $taskType, array $payload = []): array;

    public function requestCollaboration(string $toAgent, string $taskType, array $payload = []): array;

    public function subscribeToEvents(array $eventTypes): void;

    public function onMessageReceived(callable $callback): void;
}

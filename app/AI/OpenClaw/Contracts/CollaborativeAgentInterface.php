<?php

namespace App\AI\OpenClaw\Contracts;

interface CollaborativeAgentInterface extends OpenClawAgentInterface
{
    public function notifyAgent(string $agentName, array $data): void;
    public function receiveMessage(array $data): void;
}

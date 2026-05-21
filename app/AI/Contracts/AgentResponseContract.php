<?php

namespace App\AI\Contracts;

interface AgentResponseContract
{
    public function getAgentId(): string;

    public function getStatus(): string;

    public function getConfidence(): float;

    public function getSignals(array $context = []): array;

    public function getActions(array $context = []): array;

    public function getRecommendations(array $context = []): array;

    public function getMemoryUpdates(array $context = []): array;
}

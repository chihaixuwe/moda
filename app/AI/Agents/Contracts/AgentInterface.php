<?php

namespace App\AI\Agents\Contracts;

use App\AI\Agents\Core\AgentMessage;
use App\AI\Agents\Core\AgentTask;
use App\AI\Agents\Core\AgentResponse;

interface AgentInterface
{
    public function getName(): string;

    public function getDescription(): string;

    public function getCapabilities(): array;

    public function canHandle(string $taskType): bool;

    public function receiveMessage(AgentMessage $message): void;

    public function executeTask(AgentTask $task): AgentResponse;

    public function getStatus(): string;

    public function setTenantId(?int $tenantId): self;

    public function getTenantId(): ?int;
}

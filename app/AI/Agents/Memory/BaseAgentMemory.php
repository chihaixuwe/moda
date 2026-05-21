<?php

namespace App\AI\Agents\Memory;

use App\AI\Persistence\AgentMemoryRepository;

abstract class BaseAgentMemory
{
    protected AgentMemoryRepository $memoryRepository;
    protected string $agentKey;

    public function __construct(AgentMemoryRepository $memoryRepository, string $agentKey)
    {
        $this->memoryRepository = $memoryRepository;
        $this->agentKey = $agentKey;
    }

    public function store(array $memory, ?int $tenantId = null): array
    {
        return $this->memoryRepository->storeAgentMemory($this->agentKey, $memory, $tenantId);
    }

    public function recall(?int $tenantId = null): array
    {
        return $this->memoryRepository->recallAgentMemory($this->agentKey, $tenantId);
    }
}

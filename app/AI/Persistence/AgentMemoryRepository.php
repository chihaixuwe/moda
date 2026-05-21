<?php

namespace App\AI\Persistence;

use App\AI\Memory\MemoryManager;

class AgentMemoryRepository
{
    protected MemoryManager $memoryManager;

    public function __construct(MemoryManager $memoryManager)
    {
        $this->memoryManager = $memoryManager;
    }

    public function storeAgentMemory(string $agentKey, array $memory, ?int $tenantId = null): array
    {
        $record = $this->memoryManager->store(
            'agent_memory',
            $agentKey,
            $memory,
            sprintf('agent_memory_%s', $agentKey),
            'agent_memory',
            $tenantId
        );

        return $record->toArray();
    }

    public function recallAgentMemory(string $agentKey, ?int $tenantId = null): array
    {
        return $this->memoryManager->recall('agent_memory', $agentKey);
    }
}

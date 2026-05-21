<?php

namespace App\AI\Persistence;

use App\AI\Cognition\CognitiveState;
use App\AI\Memory\MemoryManager;

class CognitiveStateRepository
{
    protected MemoryManager $memoryManager;

    public function __construct(MemoryManager $memoryManager)
    {
        $this->memoryManager = $memoryManager;
    }

    public function saveState(CognitiveState $state, ?int $tenantId = null): array
    {
        $record = $this->memoryManager->store(
            'cognitive',
            $state->getType(),
            $state->toArray(),
            $state->getType(),
            'cognitive_state',
            $tenantId
        );

        return $record->toArray();
    }

    public function loadState(string $type, ?int $tenantId = null): ?array
    {
        $records = $this->memoryManager->recall('cognitive', $type);

        if (empty($records)) {
            return null;
        }

        return $records[0];
    }
}

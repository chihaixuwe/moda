<?php

namespace App\AI\Persistence;

use App\AI\Cognition\TrendState;
use App\AI\Memory\MemoryManager;

class TrendStateRepository
{
    protected MemoryManager $memoryManager;

    public function __construct(MemoryManager $memoryManager)
    {
        $this->memoryManager = $memoryManager;
    }

    public function saveTrendState(TrendState $trendState, ?int $tenantId = null): array
    {
        $record = $this->memoryManager->store(
            'trend',
            'trend_state',
            $trendState->toArray(),
            'trend_state',
            'trend_state',
            $tenantId
        );

        return $record->toArray();
    }

    public function loadLatestTrendState(?int $tenantId = null): ?array
    {
        $records = $this->memoryManager->recall('trend', 'trend_state');

        if (empty($records)) {
            return null;
        }

        return $records[0];
    }
}

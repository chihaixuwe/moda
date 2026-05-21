<?php

namespace App\AI\Persistence;

use App\AI\Cognition\CognitiveState;
use App\AI\Cognition\TrendState;
use App\AI\Memory\MemoryManager;
use App\AI\Snapshots\RuntimeSnapshot;

class RuntimePersistenceManager
{
    protected MemoryManager $memoryManager;
    protected CognitiveStateRepository $cognitiveStateRepository;
    protected TrendStateRepository $trendStateRepository;
    protected AgentMemoryRepository $agentMemoryRepository;

    public function __construct(
        CognitiveStateRepository $cognitiveStateRepository,
        TrendStateRepository $trendStateRepository,
        AgentMemoryRepository $agentMemoryRepository,
        MemoryManager $memoryManager = null
    ) {
        $this->cognitiveStateRepository = $cognitiveStateRepository;
        $this->trendStateRepository = $trendStateRepository;
        $this->agentMemoryRepository = $agentMemoryRepository;
        $this->memoryManager = $memoryManager ?? new MemoryManager();
    }

    public function persistRuntimeSnapshot(RuntimeSnapshot $snapshot, ?int $tenantId = null): array
    {
        $record = $this->memoryManager->store(
            'runtime',
            'snapshot',
            $snapshot->toArray(),
            'runtime_snapshot',
            'runtime_snapshot',
            $tenantId
        );

        return $record->toArray();
    }

    public function loadLastRuntimeSnapshot(?int $tenantId = null): ?RuntimeSnapshot
    {
        $records = $this->memoryManager->recall('runtime', 'snapshot');

        if (empty($records)) {
            return null;
        }

        return RuntimeSnapshot::fromArray($records[0]['value'] ?? $records[0]);
    }

    public function saveCognitiveState(CognitiveStateRepository $repository, CognitiveState $state, ?int $tenantId = null): array
    {
        return $repository->saveState($state, $tenantId);
    }

    public function saveTrendState(TrendState $trendState, ?int $tenantId = null): array
    {
        return $this->trendStateRepository->saveTrendState($trendState, $tenantId);
    }

    public function storeAgentTrace(string $agentKey, array $memory, ?int $tenantId = null): array
    {
        return $this->agentMemoryRepository->storeAgentMemory($agentKey, $memory, $tenantId);
    }
}

<?php

namespace App\AI\MetaCivilization\Continuity;

use Illuminate\Support\Facades\Log;

class CivilizationContinuityEngine
{
    protected string $engineId;
    protected array $checkpoints;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('civilization_continuity_', true);
        $this->checkpoints = [];
        $this->config = array_merge([
            'checkpoint_retention' => 10,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function captureCheckpoint(array $state): array
    {
        $checkpointId = uniqid('checkpoint_', true);
        $checkpoint = [
            'checkpoint_id' => $checkpointId,
            'state' => $state,
            'captured_at' => now()->toDateTimeString(),
        ];
        $this->checkpoints[$checkpointId] = $checkpoint;
        Log::info('[CivilizationContinuityEngine] Checkpoint captured', ['checkpoint_id' => $checkpointId]);

        return $checkpoint;
    }

    public function getCheckpoints(): array
    {
        return array_values($this->checkpoints);
    }
}

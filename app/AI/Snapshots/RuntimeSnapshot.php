<?php

namespace App\AI\Snapshots;

class RuntimeSnapshot extends CognitiveSnapshot
{
    public function __construct(array $runtimeState = [], ?string $snapshotId = null)
    {
        parent::__construct('runtime_snapshot', [
            'runtime_state' => $runtimeState,
        ], $snapshotId);
    }

    public function getRuntimeState(): array
    {
        return $this->getPayload()['runtime_state'] ?? [];
    }
}

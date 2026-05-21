<?php

namespace App\AI\Agents\Memory;

class DesignerMemory extends BaseAgentMemory
{
    public function rememberDesignIteration(array $iteration, ?int $tenantId = null): array
    {
        return $this->store([
            'type' => 'design_iteration',
            'iteration' => $iteration,
            'remembered_at' => now()->toDateTimeString(),
        ], $tenantId);
    }
}

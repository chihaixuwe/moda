<?php

namespace App\AI\Agents\Memory;

class TrendMemory extends BaseAgentMemory
{
    public function rememberTrendSignal(array $signal, ?int $tenantId = null): array
    {
        return $this->store([
            'type' => 'trend_signal',
            'signal' => $signal,
            'remembered_at' => now()->toDateTimeString(),
        ], $tenantId);
    }
}

<?php

namespace App\AI\Agents\Memory;

class StylistMemory extends BaseAgentMemory
{
    public function rememberStyleAdvice(array $advice, ?int $tenantId = null): array
    {
        return $this->store([
            'type' => 'style_advice',
            'advice' => $advice,
            'remembered_at' => now()->toDateTimeString(),
        ], $tenantId);
    }
}

<?php

namespace App\AI\Agents\Memory;

class BuyerMemory extends BaseAgentMemory
{
    public function rememberPurchasePattern(array $purchaseData, ?int $tenantId = null): array
    {
        return $this->store([
            'type' => 'purchase_pattern',
            'purchase_data' => $purchaseData,
            'remembered_at' => now()->toDateTimeString(),
        ], $tenantId);
    }
}

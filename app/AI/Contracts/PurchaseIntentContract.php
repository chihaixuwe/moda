<?php

namespace App\AI\Contracts;

interface PurchaseIntentContract extends AgentResponseContract
{
    public function analyzePurchaseIntent(string $userId, array $outfit, array $context = []): array;
}

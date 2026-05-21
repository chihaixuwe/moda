<?php

namespace App\AI\Hooks;

use App\AI\Events\TryOnEvent;
use App\AI\Runtime\AIEventBus;

class TryOnHook extends BaseHook
{
    public function virtualTryOn(string $userId, string $tenantId, string $productId, string $size, string $color, array $productData = [], array $measurements = [], array $context = []): void
    {
        $event = TryOnEvent::virtualTryOn($userId, $tenantId, $productId, $size, $color, $productData, $measurements, $context);
        $this->publish('fashion.try_on', ['event' => $event, 'source' => 'try_on']);
    }

    public function arTryOn(string $userId, string $tenantId, string $productId, string $size, string $color, array $productData = [], array $arMetrics = [], array $context = []): void
    {
        $event = TryOnEvent::arTryOn($userId, $tenantId, $productId, $size, $color, $productData, $arMetrics, $context);
        $this->publish('fashion.try_on', ['event' => $event, 'source' => 'try_on']);
    }
}

<?php

namespace App\AI\Hooks;

use App\AI\Events\PurchaseEvent;
use App\AI\Runtime\AIEventBus;

class PurchaseHook extends BaseHook
{
    public function completePurchase(string $userId, string $tenantId, string $orderId, array $items, float $totalAmount, string $currency, string $paymentMethod, array $orderData = [], array $context = []): void
    {
        $event = PurchaseEvent::completePurchase($userId, $tenantId, $orderId, $items, $totalAmount, $currency, $paymentMethod, $orderData, $context);
        $this->publish('fashion.purchase', ['event' => $event, 'source' => 'purchase']);
    }

    public function returnPurchase(string $userId, string $tenantId, string $orderId, array $returnedItems, float $refundAmount, string $reason, array $context = []): void
    {
        $event = PurchaseEvent::returnPurchase($userId, $tenantId, $orderId, $returnedItems, $refundAmount, $reason, $context);
        $this->publish('fashion.purchase', ['event' => $event, 'source' => 'purchase']);
    }
}

<?php

namespace App\AI\Hooks;

use App\AI\Events\BehaviorEvent;
use App\AI\Runtime\AIEventBus;

class ProductInteractionHook extends BaseHook
{
    public function trackView(string $userId, string $tenantId, string $productId, array $context = []): void
    {
        $event = BehaviorEvent::viewProduct($userId, $tenantId, $productId, $context, $context);
        $this->publish('fashion.behavior', ['event' => $event, 'source' => 'product_interaction']);
    }

    public function trackLike(string $userId, string $tenantId, string $productId, array $context = []): void
    {
        $event = BehaviorEvent::likeProduct($userId, $tenantId, $productId, $context, $context);
        $this->publish('fashion.behavior', ['event' => $event, 'source' => 'product_interaction']);
    }

    public function trackSave(string $userId, string $tenantId, string $productId, array $context = []): void
    {
        $event = BehaviorEvent::saveProduct($userId, $tenantId, $productId, $context, $context);
        $this->publish('fashion.behavior', ['event' => $event, 'source' => 'product_interaction']);
    }

    public function addToCart(string $userId, string $tenantId, string $productId, int $quantity, string $size = null, string $color = null, array $context = []): void
    {
        $event = BehaviorEvent::addToCart($userId, $tenantId, $productId, $quantity, $size, $color, $context, $context);
        $this->publish('fashion.behavior', ['event' => $event, 'source' => 'product_interaction']);
    }
}

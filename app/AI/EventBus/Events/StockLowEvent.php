<?php

namespace App\AI\EventBus\Events;

use App\AI\EventBus\AIEvent;

class StockLowEvent extends AIEvent
{
    public function __construct(array $payload, ?int $tenantId = null)
    {
        parent::__construct(
            'stock.low',
            $payload,
            $tenantId,
            self::PRIORITY_HIGH
        );
    }

    public function getProductId(): ?int
    {
        return $this->get('product_id');
    }

    public function getProductName(): ?string
    {
        return $this->get('product_name');
    }

    public function getWarehouseId(): ?int
    {
        return $this->get('warehouse_id');
    }

    public function getCurrentQuantity(): ?int
    {
        return $this->get('current_quantity');
    }

    public function getReorderPoint(): ?int
    {
        return $this->get('reorder_point');
    }

    public function getGap(): ?int
    {
        return $this->get('gap');
    }
}

<?php

namespace App\AI\EventBus\Events;

use App\AI\EventBus\AIEvent;

class SupplierRiskEvent extends AIEvent
{
    public function __construct(array $payload, ?int $tenantId = null)
    {
        parent::__construct(
            'supplier.risk',
            $payload,
            $tenantId,
            self::PRIORITY_HIGH
        );
    }

    public function getSupplierId(): ?int
    {
        return $this->get('supplier_id');
    }

    public function getSupplierName(): ?string
    {
        return $this->get('supplier_name');
    }

    public function getRiskType(): ?string
    {
        return $this->get('risk_type');
    }

    public function getRiskLevel(): ?string
    {
        return $this->get('risk_level');
    }

    public function getDescription(): ?string
    {
        return $this->get('description');
    }

    public function getLateShipmentCount(): ?int
    {
        return $this->get('late_shipment_count');
    }

    public function getPriceIncrease(): ?float
    {
        return $this->get('price_increase_percent');
    }
}

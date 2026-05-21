<?php

namespace App\AI\EventBus\Events;

use App\AI\EventBus\AIEvent;

class CashflowRiskEvent extends AIEvent
{
    public function __construct(array $payload, ?int $tenantId = null)
    {
        parent::__construct(
            'cashflow.risk',
            $payload,
            $tenantId,
            self::PRIORITY_CRITICAL
        );
    }

    public function getCurrentCash(): ?float
    {
        return $this->get('current_cash');
    }

    public function getPendingPayables(): ?float
    {
        return $this->get('pending_payables');
    }

    public function getPendingReceivables(): ?float
    {
        return $this->get('pending_receivables');
    }

    public function getNetCashflow(): ?float
    {
        return $this->get('net_cashflow');
    }

    public function getRiskLevel(): ?string
    {
        return $this->get('risk_level');
    }

    public function getCashRatio(): ?float
    {
        return $this->get('cash_ratio');
    }

    public function getDescription(): ?string
    {
        return $this->get('description');
    }
}

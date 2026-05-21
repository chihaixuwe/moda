<?php

namespace App\AI\BusinessOS\Data;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FinancialDataService
{
    protected string $serviceId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->serviceId = uniqid('financial_data_', true);
        $this->config = array_merge([
            'data_source' => 'database',
            'cache_ttl' => 3600,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getServiceId(): string
    {
        return $this->serviceId;
    }

    public function collect(): array
    {
        Log::info("[FinancialDataService] Collecting financial data", [
            'service_id' => $this->serviceId,
        ]);

        $financialData = [
            'collected_at' => Carbon::now()->toDateTimeString(),
            'cash_balance' => $this->getCashBalance(),
            'profit_margin' => $this->getProfitMargin(),
            'burn_rate' => $this->getBurnRate(),
            'revenue' => $this->getRevenue(),
            'expenses' => $this->getExpenses(),
            'accounts_receivable' => $this->getAccountsReceivable(),
            'accounts_payable' => $this->getAccountsPayable(),
        ];

        $this->updatedAt = Carbon::now();

        Log::info("[FinancialDataService] Financial data collected", [
            'cash_balance' => $financialData['cash_balance'],
            'profit_margin' => $financialData['profit_margin'],
        ]);

        return $financialData;
    }

    protected function getCashBalance(): float
    {
        return 500000 + (mt_rand(-50000, 50000));
    }

    protected function getProfitMargin(): float
    {
        return 0.15 + (mt_rand(-50, 50) / 1000);
    }

    protected function getBurnRate(): float
    {
        return 20000 + (mt_rand(-5000, 5000));
    }

    protected function getRevenue(): float
    {
        return 100000 + (mt_rand(-20000, 20000));
    }

    protected function getExpenses(): float
    {
        return 85000 + (mt_rand(-15000, 15000));
    }

    protected function getAccountsReceivable(): float
    {
        return 30000 + (mt_rand(-10000, 10000));
    }

    protected function getAccountsPayable(): float
    {
        return 25000 + (mt_rand(-8000, 8000));
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->serviceId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Financial Data Service】\n" .
               "Service ID: {$this->serviceId}\n" .
               "Data Source: {$this->config['data_source']}\n";
    }
}

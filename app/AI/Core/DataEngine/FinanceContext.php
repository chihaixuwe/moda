<?php

namespace App\AI\Core\DataEngine;

use App\Models\Sale;
use App\Models\PurchaseOrder;
use App\Models\Payment;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class FinanceContext
{
    protected ?int $tenantId;
    protected ?Collection $sales;
    protected ?Collection $purchases;
    protected ?Collection $payments;
    protected ?array $financeStats;
    protected ?Carbon $startDate;
    protected ?Carbon $endDate;

    public function __construct(?int $tenantId = null, ?Carbon $startDate = null, ?Carbon $endDate = null)
    {
        $this->tenantId = $tenantId;
        $this->sales = null;
        $this->purchases = null;
        $this->payments = null;
        $this->financeStats = null;
        $this->startDate = $startDate ?? Carbon::now()->subDays(30);
        $this->endDate = $endDate ?? Carbon::now();
    }

    public function getSales(): Collection
    {
        if ($this->sales === null) {
            $query = Sale::with(['items', 'items.product']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $query->whereBetween('order_date', [$this->startDate, $this->endDate]);
            $this->sales = $query->get();
        }
        return $this->sales;
    }

    public function getPurchases(): Collection
    {
        if ($this->purchases === null) {
            $query = PurchaseOrder::with(['supplier']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $query->whereBetween('created_at', [$this->startDate, $this->endDate]);
            $this->purchases = $query->get();
        }
        return $this->purchases;
    }

    public function getPayments(): Collection
    {
        if ($this->payments === null) {
            $query = Payment::query();
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $query->whereBetween('payment_date', [$this->startDate, $this->endDate]);
            $this->payments = $query->get();
        }
        return $this->payments;
    }

    public function getTotalRevenue(): float
    {
        return $this->getSales()->sum('total');
    }

    public function getTotalCostOfGoodsSold(): float
    {
        return $this->getSales()->sum(function ($sale) {
            return $sale->items->sum(function ($item) {
                $cost = $item->product?->cost ?? 0;
                return $item->quantity * $cost;
            });
        });
    }

    public function getGrossProfit(): float
    {
        return $this->getTotalRevenue() - $this->getTotalCostOfGoodsSold();
    }

    public function getGrossMargin(): float
    {
        $revenue = $this->getTotalRevenue();
        if ($revenue <= 0) {
            return 0;
        }
        return $this->getGrossProfit() / $revenue;
    }

    public function getTotalPurchaseCost(): float
    {
        return $this->getPurchases()->sum('total_cost');
    }

    public function getNetProfit(): float
    {
        return $this->getGrossProfit() - $this->getTotalPurchaseCost();
    }

    public function getPaymentStats(): array
    {
        $payments = $this->getPayments();
        return [
            'total_payments' => $payments->count(),
            'total_payment_amount' => $payments->sum('amount'),
            'by_method' => $payments->groupBy('payment_method')->map(function ($group) {
                return $group->sum('amount');
            }),
        ];
    }

    public function getFinanceStats(): array
    {
        if ($this->financeStats === null) {
            $revenue = $this->getTotalRevenue();
            $cogs = $this->getTotalCostOfGoodsSold();
            $grossProfit = $this->getGrossProfit();
            $purchaseCost = $this->getTotalPurchaseCost();
            $netProfit = $this->getNetProfit();

            $this->financeStats = [
                'period_start' => $this->startDate->toDateString(),
                'period_end' => $this->endDate->toDateString(),
                'total_revenue' => $revenue,
                'cost_of_goods_sold' => $cogs,
                'gross_profit' => $grossProfit,
                'gross_margin' => $revenue > 0 ? round($grossProfit / $revenue, 4) : 0,
                'total_purchase_cost' => $purchaseCost,
                'net_profit' => $netProfit,
                'net_margin' => $revenue > 0 ? round($netProfit / $revenue, 4) : 0,
                'order_count' => $this->getSales()->count(),
                'purchase_count' => $this->getPurchases()->count(),
                'avg_order_value' => $this->getSales()->count() > 0 ? round($revenue / $this->getSales()->count(), 2) : 0,
                'finance_health_score' => $this->calculateFinanceHealthScore(),
                'payment_stats' => $this->getPaymentStats(),
                'daily_finance' => $this->getDailyFinance(),
            ];
        }
        return $this->financeStats;
    }

    protected function calculateFinanceHealthScore(): float
    {
        $score = 0;
        $grossMargin = $this->getGrossMargin();
        $netMargin = $this->getFinanceStats()['net_margin'] ?? 0;

        if ($grossMargin >= 0.4) $score += 30;
        elseif ($grossMargin >= 0.3) $score += 20;
        elseif ($grossMargin >= 0.2) $score += 10;

        if ($netMargin >= 0.2) $score += 30;
        elseif ($netMargin >= 0.1) $score += 20;
        elseif ($netMargin >= 0.05) $score += 10;

        if ($this->getTotalRevenue() > 0 && $this->getNetProfit() > 0) $score += 40;

        return min($score, 100);
    }

    public function getDailyFinance(): Collection
    {
        return $this->getSales()
            ->groupBy(function ($sale) {
                return $sale->order_date->toDateString();
            })
            ->map(function ($salesOnDay) {
                $dayRevenue = $salesOnDay->sum('total');
                $dayCOGS = $salesOnDay->sum(function ($sale) {
                    return $sale->items->sum(function ($item) {
                        $cost = $item->product?->cost ?? 0;
                        return $item->quantity * $cost;
                    });
                });
                return [
                    'date' => $salesOnDay->first()->order_date->toDateString(),
                    'revenue' => $dayRevenue,
                    'cogs' => $dayCOGS,
                    'gross_profit' => $dayRevenue - $dayCOGS,
                    'order_count' => $salesOnDay->count(),
                ];
            })
            ->values();
    }

    public function setDateRange(Carbon $startDate, Carbon $endDate): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->sales = null;
        $this->purchases = null;
        $this->payments = null;
        $this->financeStats = null;
    }
}

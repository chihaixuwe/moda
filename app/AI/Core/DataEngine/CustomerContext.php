<?php

namespace App\AI\Core\DataEngine;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class CustomerContext
{
    protected ?int $tenantId;
    protected ?Collection $customers;
    protected ?Collection $customerSales;
    protected ?array $customerStats;
    protected ?Carbon $startDate;
    protected ?Carbon $endDate;

    public function __construct(?int $tenantId = null, ?Carbon $startDate = null, ?Carbon $endDate = null)
    {
        $this->tenantId = $tenantId;
        $this->customers = null;
        $this->customerSales = null;
        $this->customerStats = null;
        $this->startDate = $startDate ?? Carbon::now()->subDays(90);
        $this->endDate = $endDate ?? Carbon::now();
    }

    public function getCustomers(): Collection
    {
        if ($this->customers === null) {
            $query = Customer::with(['sales']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $this->customers = $query->get();
        }
        return $this->customers;
    }

    public function getCustomerSales(): Collection
    {
        if ($this->customerSales === null) {
            $query = Sale::with(['customer', 'items']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $query->whereBetween('order_date', [$this->startDate, $this->endDate]);
            $this->customerSales = $query->get();
        }
        return $this->customerSales;
    }

    public function getTopCustomers(int $limit = 10): Collection
    {
        return $this->getCustomerSales()
            ->groupBy('customer_id')
            ->filter(function ($sales, $customerId) {
                return $customerId !== null;
            })
            ->map(function ($sales) {
                $firstSale = $sales->first();
                $customer = $firstSale->customer;
                return [
                    'customer_id' => $firstSale->customer_id,
                    'customer_name' => $customer?->name ?? 'Unknown',
                    'customer_email' => $customer?->email ?? null,
                    'customer_phone' => $customer?->phone ?? null,
                    'total_spent' => $sales->sum('total'),
                    'order_count' => $sales->count(),
                    'avg_order_value' => $sales->count() > 0 ? round($sales->sum('total') / $sales->count(), 2) : 0,
                    'last_order_date' => $sales->max('order_date')->toDateString(),
                    'first_order_date' => $sales->min('order_date')->toDateString(),
                ];
            })
            ->sortByDesc('total_spent')
            ->take($limit)
            ->values();
    }

    public function getInactiveCustomers(int $daysThreshold = 30): Collection
    {
        $inactiveSince = Carbon::now()->subDays($daysThreshold);

        return $this->getCustomers()->filter(function ($customer) use ($inactiveSince) {
            $lastSale = $customer->sales->sortByDesc('order_date')->first();
            if (!$lastSale) {
                return true;
            }
            return $lastSale->order_date < $inactiveSince;
        })->values()->map(function ($customer) {
            $lastSale = $customer->sales->sortByDesc('order_date')->first();
            return [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'last_order_date' => $lastSale?->order_date?->toDateString() ?? null,
                'days_since_last_order' => $lastSale ? $lastSale->order_date->diffInDays(Carbon::now()) : null,
                'total_spent' => $customer->sales->sum('total'),
                'order_count' => $customer->sales->count(),
            ];
        });
    }

    public function getNewCustomers(): Collection
    {
        return $this->getCustomers()->filter(function ($customer) {
            $firstSale = $customer->sales->sortBy('order_date')->first();
            if (!$firstSale) {
                return false;
            }
            return $firstSale->order_date >= $this->startDate && $firstSale->order_date <= $this->endDate;
        })->values();
    }

    public function getCustomerRetentionRate(): float
    {
        $totalCustomers = $this->getCustomers()->count();
        if ($totalCustomers === 0) {
            return 100;
        }
        $activeCustomers = $totalCustomers - $this->getInactiveCustomers()->count();
        return round(($activeCustomers / $totalCustomers) * 100, 2);
    }

    public function getCustomerStats(): array
    {
        if ($this->customerStats === null) {
            $customers = $this->getCustomers();
            $customerSales = $this->getCustomerSales();

            $this->customerStats = [
                'period_start' => $this->startDate->toDateString(),
                'period_end' => $this->endDate->toDateString(),
                'total_customers' => $customers->count(),
                'active_customers' => $customers->count() - $this->getInactiveCustomers()->count(),
                'inactive_customers' => $this->getInactiveCustomers()->count(),
                'new_customers' => $this->getNewCustomers()->count(),
                'retention_rate' => $this->getCustomerRetentionRate(),
                'total_customer_revenue' => $customerSales->sum('total'),
                'avg_customer_lifetime_value' => $customers->count() > 0 ? round($customerSales->sum('total') / $customers->count(), 2) : 0,
                'top_customers' => $this->getTopCustomers(),
                'inactive_customers_list' => $this->getInactiveCustomers(),
                'customer_segmentation' => $this->segmentCustomers(),
            ];
        }
        return $this->customerStats;
    }

    protected function segmentCustomers(): array
    {
        $customers = $this->getCustomers()->map(function ($customer) {
            $totalSpent = $customer->sales->sum('total');
            $orderCount = $customer->sales->count();
            $lastSale = $customer->sales->sortByDesc('order_date')->first();
            $daysSinceLastOrder = $lastSale ? $lastSale->order_date->diffInDays(Carbon::now()) : 999;

            $segment = 'new';
            if ($totalSpent >= 5000 && $orderCount >= 10 && $daysSinceLastOrder <= 30) {
                $segment = 'vip';
            } elseif ($totalSpent >= 1000 && $orderCount >= 3 && $daysSinceLastOrder <= 60) {
                $segment = 'regular';
            } elseif ($daysSinceLastOrder > 60) {
                $segment = 'at_risk';
            }

            return [
                'customer_id' => $customer->id,
                'name' => $customer->name,
                'total_spent' => $totalSpent,
                'order_count' => $orderCount,
                'days_since_last_order' => $daysSinceLastOrder,
                'segment' => $segment,
            ];
        });

        return [
            'vip' => $customers->where('segment', 'vip')->count(),
            'regular' => $customers->where('segment', 'regular')->count(),
            'new' => $customers->where('segment', 'new')->count(),
            'at_risk' => $customers->where('segment', 'at_risk')->count(),
        ];
    }

    public function getCustomerById(int $customerId): ?Customer
    {
        return $this->getCustomers()->firstWhere('id', $customerId);
    }

    public function setDateRange(Carbon $startDate, Carbon $endDate): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->customers = null;
        $this->customerSales = null;
        $this->customerStats = null;
    }
}

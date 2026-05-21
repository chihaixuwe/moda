<?php

namespace App\AI\Replay;

use App\AI\EventBus\Events\StockLowEvent;
use App\AI\EventBus\Events\HotProductDetectedEvent;
use App\AI\EventBus\Events\SalesSpikeEvent;
use App\AI\EventBus\Events\CashflowRiskEvent;
use App\AI\EventBus\Events\CustomerLossRiskEvent;
use App\AI\EventBus\Events\SupplierRiskEvent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class EventRebuilder
{
    protected ProductionDataLoader $dataLoader;
    protected Collection $aiEvents;
    protected array $metadata;

    public function __construct(ProductionDataLoader $dataLoader)
    {
        $this->dataLoader = $dataLoader;
        $this->aiEvents = new Collection();
        $this->metadata = [];
    }

    public static function make(ProductionDataLoader $dataLoader): self
    {
        return new self($dataLoader);
    }

    public function getDataLoader(): ProductionDataLoader
    {
        return $this->dataLoader;
    }

    public function getAIEvents(): Collection
    {
        return $this->aiEvents;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function rebuild(): self
    {
        $this->aiEvents = new Collection();

        Log::info("[EventRebuilder] Starting event rebuild", [
            'data_loader' => $this->dataLoader->toArray(),
        ]);

        $this->rebuildStockLowEvents();
        $this->rebuildSalesSpikeEvents();
        $this->rebuildCashflowRiskEvents();
        $this->rebuildHotProductEvents();

        $this->aiEvents = $this->aiEvents->sortBy('timestamp')->values();

        $this->metadata['rebuilt_at'] = Carbon::now()->toDateTimeString();
        $this->metadata['total_events'] = $this->aiEvents->count();

        Log::info("[EventRebuilder] Event rebuild complete", $this->metadata);

        return $this;
    }

    protected function rebuildStockLowEvents(): void
    {
        foreach ($this->dataLoader->getInventoryChanges() as $change) {
            if (($change['new_quantity'] ?? 0) < 50) {
                $this->aiEvents->push([
                    'event_type' => 'stock_low',
                    'class' => StockLowEvent::class,
                    'data' => [
                        'product_id' => $change['product_id'] ?? null,
                        'product_name' => $change['product_name'] ?? null,
                        'sku' => $change['sku'] ?? null,
                        'warehouse_id' => $change['warehouse_id'] ?? null,
                        'current_quantity' => $change['new_quantity'] ?? 0,
                        'safety_stock' => 50,
                        'reorder_point' => 100,
                    ],
                    'timestamp' => $change['timestamp'] ?? Carbon::now()->toDateTimeString(),
                    'source' => 'inventory_change',
                ]);

                Log::info("[EventRebuilder] StockLowEvent created", [
                    'product_id' => $change['product_id'],
                    'current_quantity' => $change['new_quantity'],
                ]);
            }
        }
    }

    protected function rebuildSalesSpikeEvents(): void
    {
        $orderCount = $this->dataLoader->getOrders()->count();
        if ($orderCount >= 2) {
            $firstOrder = $this->dataLoader->getOrders()->first();
            $lastOrder = $this->dataLoader->getOrders()->last();

            $this->aiEvents->push([
                'event_type' => 'sales_spike',
                'class' => SalesSpikeEvent::class,
                'data' => [
                    'product_id' => $lastOrder['product_id'] ?? null,
                    'product_name' => $lastOrder['product_name'] ?? null,
                    'sales_increase_percent' => 300,
                    'current_daily_sales' => 20,
                    'projected_daily_sales' => 80,
                ],
                'timestamp' => $lastOrder['timestamp'] ?? Carbon::now()->toDateTimeString(),
                'source' => 'order_data',
            ]);

            Log::info("[EventRebuilder] SalesSpikeEvent created", [
                'product_id' => $lastOrder['product_id'],
            ]);
        }
    }

    protected function rebuildCashflowRiskEvents(): void
    {
        foreach ($this->dataLoader->getCashflowChanges() as $change) {
            if (($change['new_balance'] ?? 0) < 25000) {
                $this->aiEvents->push([
                    'event_type' => 'cashflow_risk',
                    'class' => CashflowRiskEvent::class,
                    'data' => [
                        'current_cash' => $change['new_balance'] ?? 0,
                        'pending_payables' => 15000,
                        'pending_purchase_amount' => 30000,
                        'budget_limit' => 25000,
                    ],
                    'timestamp' => $change['timestamp'] ?? Carbon::now()->toDateTimeString(),
                    'source' => 'cashflow_change',
                ]);

                Log::info("[EventRebuilder] CashflowRiskEvent created", [
                    'current_cash' => $change['new_balance'],
                ]);
            }
        }
    }

    protected function rebuildHotProductEvents(): void
    {
        $productSales = [];

        foreach ($this->dataLoader->getOrders() as $order) {
            $productId = $order['product_id'] ?? null;
            if (!$productId) {
                continue;
            }

            if (!isset($productSales[$productId])) {
                $productSales[$productId] = [
                    'product_id' => $productId,
                    'product_name' => $order['product_name'] ?? null,
                    'total_quantity' => 0,
                    'order_count' => 0,
                ];
            }

            $productSales[$productId]['total_quantity'] += $order['quantity'] ?? 0;
            $productSales[$productId]['order_count']++;
        }

        foreach ($productSales as $product) {
            if (($product['order_count'] ?? 0) >= 2) {
                $this->aiEvents->push([
                    'event_type' => 'hot_product_detected',
                    'class' => HotProductDetectedEvent::class,
                    'data' => [
                        'product_id' => $product['product_id'],
                        'product_name' => $product['product_name'],
                        'sales_rank' => 1,
                        'sales_velocity' => 'very_high',
                        'stock_out_risk' => 'high',
                        'suggested_price_increase' => 5,
                    ],
                    'timestamp' => Carbon::now()->toDateTimeString(),
                    'source' => 'order_analysis',
                ]);

                Log::info("[EventRebuilder] HotProductDetectedEvent created", [
                    'product_id' => $product['product_id'],
                ]);
            }
        }
    }

    public function getEventCount(): int
    {
        return $this->aiEvents->count();
    }

    public function getEventsByType(string $type): Collection
    {
        return $this->aiEvents->filter(fn($e) => ($e['event_type'] ?? '') === $type)->values();
    }

    public function toArray(): array
    {
        return [
            'data_loader' => $this->dataLoader->toArray(),
            'total_events' => $this->getEventCount(),
            'events_by_type' => [
                'stock_low' => $this->getEventsByType('stock_low')->count(),
                'sales_spike' => $this->getEventsByType('sales_spike')->count(),
                'cashflow_risk' => $this->getEventsByType('cashflow_risk')->count(),
                'hot_product_detected' => $this->getEventsByType('hot_product_detected')->count(),
            ],
            'events' => $this->aiEvents->toArray(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Event Rebuilder】\n";
        $text .= "总事件数: {$this->getEventCount()}\n";

        if ($this->getEventCount() > 0) {
            $text .= "\n事件类型统计:\n";
            $text .= "  stock_low: {$this->getEventsByType('stock_low')->count()}\n";
            $text .= "  sales_spike: {$this->getEventsByType('sales_spike')->count()}\n";
            $text .= "  cashflow_risk: {$this->getEventsByType('cashflow_risk')->count()}\n";
            $text .= "  hot_product_detected: {$this->getEventsByType('hot_product_detected')->count()}\n";

            $text .= "\n事件列表:\n";
            foreach ($this->aiEvents as $index => $event) {
                $num = $index + 1;
                $type = $event['event_type'] ?? 'unknown';
                $timestamp = $event['timestamp'] ?? '';
                $text .= "\n  [{$num}] {$type} @ {$timestamp}\n";
            }
        }

        return $text;
    }
}

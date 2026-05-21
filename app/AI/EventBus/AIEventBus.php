<?php

namespace App\AI\EventBus;

use App\AI\EventBus\Events\StockLowEvent;
use App\AI\EventBus\Events\HotProductDetectedEvent;
use App\AI\EventBus\Events\SupplierRiskEvent;
use App\AI\EventBus\Events\SalesSpikeEvent;
use App\AI\EventBus\Events\CustomerLossRiskEvent;
use App\AI\EventBus\Events\CashflowRiskEvent;

class AIEventBus
{
    protected ?int $tenantId;
    protected AIEventDispatcher $dispatcher;
    protected AIEventSubscriber $subscriber;
    protected AIEventHistory $history;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->history = AIEventHistory::make($tenantId);
        $this->dispatcher = AIEventDispatcher::make($tenantId, $this->history);
        $this->subscriber = AIEventSubscriber::make($tenantId, $this->dispatcher);
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public static function dispatch(AIEvent $event): array
    {
        $bus = self::make($event->getTenantId());
        return $bus->dispatcher->dispatch($event);
    }

    public static function stockLow(array $payload, ?int $tenantId = null): array
    {
        $event = new StockLowEvent($payload, $tenantId);
        return self::dispatch($event);
    }

    public static function hotProduct(array $payload, ?int $tenantId = null): array
    {
        $event = new HotProductDetectedEvent($payload, $tenantId);
        return self::dispatch($event);
    }

    public static function supplierRisk(array $payload, ?int $tenantId = null): array
    {
        $event = new SupplierRiskEvent($payload, $tenantId);
        return self::dispatch($event);
    }

    public static function salesSpike(array $payload, ?int $tenantId = null): array
    {
        $event = new SalesSpikeEvent($payload, $tenantId);
        return self::dispatch($event);
    }

    public static function customerLossRisk(array $payload, ?int $tenantId = null): array
    {
        $event = new CustomerLossRiskEvent($payload, $tenantId);
        return self::dispatch($event);
    }

    public static function cashflowRisk(array $payload, ?int $tenantId = null): array
    {
        $event = new CashflowRiskEvent($payload, $tenantId);
        return self::dispatch($event);
    }

    public function subscribe(): AIEventSubscriber
    {
        return $this->subscriber;
    }

    public function dispatchEvent(AIEvent $event): array
    {
        return $this->dispatcher->dispatch($event);
    }

    public function getDispatcher(): AIEventDispatcher
    {
        return $this->dispatcher;
    }

    public function getHistory(): AIEventHistory
    {
        return $this->history;
    }

    public function getSubscriber(): AIEventSubscriber
    {
        return $this->subscriber;
    }

    public function toText(): string
    {
        $stats = $this->history->getStats();

        $text = "【AI 企业事件总线】\n\n";
        $text .= "总事件数：{$stats['total']}\n\n";

        $text .= "📊 事件统计：\n";
        $text .= "  • 过去1小时：{$stats['last_hour']}\n";
        $text .= "  • 过去24小时：{$stats['last_24h']}\n";
        $text .= "  • 过去7天：{$stats['last_7d']}\n\n";

        $text .= "🎯 按优先级：\n";
        $text .= "  • Critical：{$stats['by_priority']['critical']}\n";
        $text .= "  • High：{$stats['by_priority']['high']}\n";
        $text .= "  • Medium：{$stats['by_priority']['medium']}\n";
        $text .= "  • Low：{$stats['by_priority']['low']}\n";

        return $text;
    }
}

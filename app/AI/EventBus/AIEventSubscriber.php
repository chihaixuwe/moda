<?php

namespace App\AI\EventBus;

use Closure;

class AIEventSubscriber
{
    protected ?int $tenantId;
    protected AIEventDispatcher $dispatcher;

    public function __construct(?int $tenantId = null, ?AIEventDispatcher $dispatcher = null)
    {
        $this->tenantId = $tenantId;
        $this->dispatcher = $dispatcher ?? AIEventDispatcher::make($tenantId);
    }

    public static function make(?int $tenantId = null, ?AIEventDispatcher $dispatcher = null): self
    {
        return new self($tenantId, $dispatcher);
    }

    public function subscribeToInventoryEvents(Closure $callback): self
    {
        $this->dispatcher->addListener('stock.low', $callback, 'inventory.stock_low', 10);
        $this->dispatcher->addListener('stock.out_of_stock', $callback, 'inventory.out_of_stock', 10);
        $this->dispatcher->addListener('stock.overstock', $callback, 'inventory.overstock', 5);

        return $this;
    }

    public function subscribeToSalesEvents(Closure $callback): self
    {
        $this->dispatcher->addListener('sales.spike', $callback, 'sales.spike', 10);
        $this->dispatcher->addListener('sales.hot_product', $callback, 'sales.hot_product', 10);
        $this->dispatcher->addListener('sales.drop', $callback, 'sales.drop', 5);

        return $this;
    }

    public function subscribeToPurchaseEvents(Closure $callback): self
    {
        $this->dispatcher->addListener('supplier.risk', $callback, 'purchase.supplier_risk', 10);
        $this->dispatcher->addListener('supplier.price_change', $callback, 'purchase.price_change', 5);

        return $this;
    }

    public function subscribeToFinanceEvents(Closure $callback): self
    {
        $this->dispatcher->addListener('cashflow.risk', $callback, 'finance.cashflow_risk', 10);
        $this->dispatcher->addListener('profit.change', $callback, 'finance.profit_change', 5);

        return $this;
    }

    public function subscribeToCustomerEvents(Closure $callback): self
    {
        $this->dispatcher->addListener('customer.loss_risk', $callback, 'customer.loss_risk', 10);
        $this->dispatcher->addListener('customer.vip', $callback, 'customer.vip', 5);

        return $this;
    }

    public function subscribeToAllEvents(Closure $callback): self
    {
        $this->subscribeToInventoryEvents($callback);
        $this->subscribeToSalesEvents($callback);
        $this->subscribeToPurchaseEvents($callback);
        $this->subscribeToFinanceEvents($callback);
        $this->subscribeToCustomerEvents($callback);

        return $this;
    }

    public function subscribeToCEO(Closure $callback): self
    {
        $this->dispatcher->addListener('stock.low', $callback, 'ceo.stock_low', 10);
        $this->dispatcher->addListener('sales.spike', $callback, 'ceo.sales_spike', 10);
        $this->dispatcher->addListener('supplier.risk', $callback, 'ceo.supplier_risk', 10);
        $this->dispatcher->addListener('cashflow.risk', $callback, 'ceo.cashflow_risk', 10);
        $this->dispatcher->addListener('customer.loss_risk', $callback, 'ceo.customer_loss', 10);

        return $this;
    }

    public function on(string $eventName, Closure $callback, string $name = 'anonymous', int $priority = 0): self
    {
        $this->dispatcher->addListener($eventName, $callback, $name, $priority);
        return $this;
    }

    public function getDispatcher(): AIEventDispatcher
    {
        return $this->dispatcher;
    }
}

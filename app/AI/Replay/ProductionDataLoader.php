<?php

namespace App\AI\Replay;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ProductionDataLoader
{
    protected ?Carbon $startDate = null;
    protected ?Carbon $endDate = null;
    protected ?int $tenantId = null;
    protected Collection $orders;
    protected Collection $inventoryChanges;
    protected Collection $purchaseRecords;
    protected Collection $cashflowChanges;
    protected array $metadata;

    public function __construct(
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        ?int $tenantId = null
    ) {
        $this->startDate = $startDate ?? Carbon::now()->subDays(30);
        $this->endDate = $endDate ?? Carbon::now();
        $this->tenantId = $tenantId;
        $this->orders = new Collection();
        $this->inventoryChanges = new Collection();
        $this->purchaseRecords = new Collection();
        $this->cashflowChanges = new Collection();
        $this->metadata = [];
    }

    public static function make(
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        ?int $tenantId = null
    ): self {
        return new self($startDate, $endDate, $tenantId);
    }

    public function getStartDate(): ?Carbon
    {
        return $this->startDate;
    }

    public function setStartDate(Carbon $date): self
    {
        $this->startDate = $date;
        return $this;
    }

    public function getEndDate(): ?Carbon
    {
        return $this->endDate;
    }

    public function setEndDate(Carbon $date): self
    {
        $this->endDate = $date;
        return $this;
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function setTenantId(?int $tenantId): self
    {
        $this->tenantId = $tenantId;
        return $this;
    }

    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function getInventoryChanges(): Collection
    {
        return $this->inventoryChanges;
    }

    public function getPurchaseRecords(): Collection
    {
        return $this->purchaseRecords;
    }

    public function getCashflowChanges(): Collection
    {
        return $this->cashflowChanges;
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

    public function loadOrders(): self
    {
        $this->orders = $this->loadMockOrders();

        Log::info("[ProductionDataLoader] Orders loaded", [
            'count' => $this->orders->count(),
            'date_range' => [$this->startDate, $this->endDate],
        ]);

        return $this;
    }

    public function loadInventoryChanges(): self
    {
        $this->inventoryChanges = $this->loadMockInventoryChanges();

        Log::info("[ProductionDataLoader] Inventory changes loaded", [
            'count' => $this->inventoryChanges->count(),
        ]);

        return $this;
    }

    public function loadPurchaseRecords(): self
    {
        $this->purchaseRecords = $this->loadMockPurchaseRecords();

        Log::info("[ProductionDataLoader] Purchase records loaded", [
            'count' => $this->purchaseRecords->count(),
        ]);

        return $this;
    }

    public function loadCashflowChanges(): self
    {
        $this->cashflowChanges = $this->loadMockCashflowChanges();

        Log::info("[ProductionDataLoader] Cashflow changes loaded", [
            'count' => $this->cashflowChanges->count(),
        ]);

        return $this;
    }

    public function loadAll(): self
    {
        $this->loadOrders();
        $this->loadInventoryChanges();
        $this->loadPurchaseRecords();
        $this->loadCashflowChanges();

        $this->metadata['loaded_at'] = Carbon::now()->toDateTimeString();
        $this->metadata['total_records'] = $this->getTotalRecordCount();

        Log::info("[ProductionDataLoader] All data loaded", $this->metadata);

        return $this;
    }

    public function getTotalRecordCount(): int
    {
        return $this->orders->count()
            + $this->inventoryChanges->count()
            + $this->purchaseRecords->count()
            + $this->cashflowChanges->count();
    }

    public function getAllEvents(): Collection
    {
        $events = new Collection();

        foreach ($this->orders as $order) {
            $events->push(array_merge($order, ['type' => 'order_created']));
        }

        foreach ($this->inventoryChanges as $change) {
            $events->push(array_merge($change, ['type' => 'inventory_changed']));
        }

        foreach ($this->purchaseRecords as $record) {
            $events->push(array_merge($record, ['type' => 'purchase_recorded']));
        }

        foreach ($this->cashflowChanges as $change) {
            $events->push(array_merge($change, ['type' => 'cashflow_changed']));
        }

        return $events->sortBy('timestamp')->values();
    }

    protected function loadMockOrders(): Collection
    {
        $orders = new Collection();

        $orders->push([
            'id' => uniqid('order_', true),
            'order_id' => 'ORD-2026-04-001',
            'product_id' => 123,
            'product_name' => '黑色卫衣',
            'sku' => 'BLACK-SWEATSHIRT-L',
            'quantity' => 25,
            'unit_price' => 29.99,
            'total' => 749.75,
            'customer_id' => 456,
            'timestamp' => Carbon::parse('2026-04-01 10:30:00')->toDateTimeString(),
        ]);

        $orders->push([
            'id' => uniqid('order_', true),
            'order_id' => 'ORD-2026-04-002',
            'product_id' => 456,
            'product_name' => '白色T恤',
            'sku' => 'WHITE-TEES-M',
            'quantity' => 80,
            'unit_price' => 14.99,
            'total' => 1199.20,
            'customer_id' => 789,
            'timestamp' => Carbon::parse('2026-04-02 14:15:00')->toDateTimeString(),
        ]);

        $orders->push([
            'id' => uniqid('order_', true),
            'order_id' => 'ORD-2026-04-003',
            'product_id' => 123,
            'product_name' => '黑色卫衣',
            'sku' => 'BLACK-SWEATSHIRT-M',
            'quantity' => 12,
            'unit_price' => 29.99,
            'total' => 359.88,
            'customer_id' => 101,
            'timestamp' => Carbon::parse('2026-04-03 09:45:00')->toDateTimeString(),
        ]);

        return $orders;
    }

    protected function loadMockInventoryChanges(): Collection
    {
        $changes = new Collection();

        $changes->push([
            'id' => uniqid('inv_', true),
            'product_id' => 123,
            'product_name' => '黑色卫衣',
            'sku' => 'BLACK-SWEATSHIRT-L',
            'warehouse_id' => 1,
            'old_quantity' => 33,
            'new_quantity' => 8,
            'change_type' => 'sales',
            'timestamp' => Carbon::parse('2026-04-01 10:30:00')->toDateTimeString(),
        ]);

        $changes->push([
            'id' => uniqid('inv_', true),
            'product_id' => 456,
            'product_name' => '白色T恤',
            'sku' => 'WHITE-TEES-M',
            'warehouse_id' => 1,
            'old_quantity' => 120,
            'new_quantity' => 40,
            'change_type' => 'sales',
            'timestamp' => Carbon::parse('2026-04-02 14:15:00')->toDateTimeString(),
        ]);

        $changes->push([
            'id' => uniqid('inv_', true),
            'product_id' => 123,
            'product_name' => '黑色卫衣',
            'sku' => 'BLACK-SWEATSHIRT-L',
            'warehouse_id' => 1,
            'old_quantity' => 8,
            'new_quantity' => 358,
            'change_type' => 'restock',
            'timestamp' => Carbon::parse('2026-04-05 08:00:00')->toDateTimeString(),
        ]);

        return $changes;
    }

    protected function loadMockPurchaseRecords(): Collection
    {
        $records = new Collection();

        $records->push([
            'id' => uniqid('purchase_', true),
            'purchase_id' => 'PUR-2026-04-001',
            'product_id' => 123,
            'product_name' => '黑色卫衣',
            'sku' => 'BLACK-SWEATSHIRT-L',
            'supplier_id' => 1,
            'supplier_name' => 'XXX供应商',
            'quantity' => 350,
            'unit_cost' => 12.5,
            'total_cost' => 4375.0,
            'decision_maker' => 'human',
            'timestamp' => Carbon::parse('2026-04-04 16:30:00')->toDateTimeString(),
        ]);

        $records->push([
            'id' => uniqid('purchase_', true),
            'purchase_id' => 'PUR-2026-04-002',
            'product_id' => 456,
            'product_name' => '白色T恤',
            'sku' => 'WHITE-TEES-M',
            'supplier_id' => 2,
            'supplier_name' => 'YYY供应商',
            'quantity' => 200,
            'unit_cost' => 6.8,
            'total_cost' => 1360.0,
            'decision_maker' => 'human',
            'timestamp' => Carbon::parse('2026-04-05 11:00:00')->toDateTimeString(),
        ]);

        return $records;
    }

    protected function loadMockCashflowChanges(): Collection
    {
        $changes = new Collection();

        $changes->push([
            'id' => uniqid('cash_', true),
            'type' => 'inflow',
            'amount' => 749.75,
            'description' => '订单 ORD-2026-04-001',
            'old_balance' => 50000.0,
            'new_balance' => 50749.75,
            'timestamp' => Carbon::parse('2026-04-01 10:30:00')->toDateTimeString(),
        ]);

        $changes->push([
            'id' => uniqid('cash_', true),
            'type' => 'outflow',
            'amount' => 4375.0,
            'description' => '采购 PUR-2026-04-001',
            'old_balance' => 50749.75,
            'new_balance' => 46374.75,
            'timestamp' => Carbon::parse('2026-04-04 16:30:00')->toDateTimeString(),
        ]);

        $changes->push([
            'id' => uniqid('cash_', true),
            'type' => 'inflow',
            'amount' => 1199.20,
            'description' => '订单 ORD-2026-04-002',
            'old_balance' => 46374.75,
            'new_balance' => 47573.95,
            'timestamp' => Carbon::parse('2026-04-02 14:15:00')->toDateTimeString(),
        ]);

        return $changes;
    }

    public function toArray(): array
    {
        return [
            'start_date' => $this->startDate?->toDateTimeString(),
            'end_date' => $this->endDate?->toDateTimeString(),
            'tenant_id' => $this->tenantId,
            'orders_count' => $this->orders->count(),
            'inventory_changes_count' => $this->inventoryChanges->count(),
            'purchase_records_count' => $this->purchaseRecords->count(),
            'cashflow_changes_count' => $this->cashflowChanges->count(),
            'total_records' => $this->getTotalRecordCount(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Production Data Loader】\n";
        $text .= "时间范围: {$this->startDate} → {$this->endDate}\n";

        if ($this->tenantId) {
            $text .= "租户 ID: {$this->tenantId}\n";
        }

        $text .= "\n数据统计:\n";
        $text .= "  订单: {$this->orders->count()}\n";
        $text .= "  库存变化: {$this->inventoryChanges->count()}\n";
        $text .= "  采购记录: {$this->purchaseRecords->count()}\n";
        $text .= "  现金流变化: {$this->cashflowChanges->count()}\n";
        $text .= "  总计: {$this->getTotalRecordCount()}\n";

        return $text;
    }
}

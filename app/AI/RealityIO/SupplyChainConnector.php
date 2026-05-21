<?php

namespace App\AI\RealityIO;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SupplyChainConnector
{
    protected string $connectorId;
    protected array $config;
    protected array $orders;
    protected array $shipments;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('supply_chain_connector_', true);
        $this->config = array_merge([
            'mock_mode' => true,
            'supplier_api_url' => env('SUPPLIER_API_URL', ''),
            'logistics_api_url' => env('LOGISTICS_API_URL', ''),
        ], $config);
        $this->orders = [];
        $this->shipments = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getConnectorId(): string
    {
        return $this->connectorId;
    }

    public function execute(array $intent): array
    {
        Log::info("[SupplyChainConnector] Executing supply chain intent", [
            'connector_id' => $this->connectorId,
            'action' => $intent['action'] ?? 'unknown',
        ]);

        if ($this->config['mock_mode']) {
            return $this->executeMock($intent);
        }

        return $this->executeReal($intent);
    }

    protected function executeMock(array $intent): array
    {
        return match ($intent['action'] ?? 'unknown') {
            'place_order' => $this->placeOrderMock($intent),
            'track_shipment' => $this->trackShipmentMock($intent),
            'sync_suppliers' => $this->syncSuppliersMock(),
            default => throw new \Exception("Unknown supply chain action: " . ($intent['action'] ?? 'unknown')),
        };
    }

    protected function executeReal(array $intent): array
    {
        Log::warning("[SupplyChainConnector] Real supply chain execution not implemented yet");

        return [
            'status' => 'not_implemented',
            'connector_id' => $this->connectorId,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function placeOrderMock(array $intent): array
    {
        $supplier = $intent['supplier'] ?? 'unknown';
        $sku = $intent['sku'] ?? 'unknown';
        $quantity = $intent['quantity'] ?? 0;

        $orderId = uniqid('sc_order_', true);

        $order = [
            'id' => $orderId,
            'order_number' => 'SC-' . rand(10000, 99999),
            'supplier' => $supplier,
            'sku' => $sku,
            'quantity' => $quantity,
            'status' => 'placed',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->orders[] = $order;
        $this->updatedAt = Carbon::now();

        $result = [
            'action' => 'place_order',
            'status' => 'completed',
            'order' => $order,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[SupplyChainConnector] Order placed (mock)", $result);

        return $result;
    }

    protected function trackShipmentMock(array $intent): array
    {
        $trackingNumber = $intent['tracking_number'] ?? 'unknown';

        $result = [
            'action' => 'track_shipment',
            'status' => 'completed',
            'tracking_number' => $trackingNumber,
            'shipment_status' => ['in_transit', 'delivered', 'pending'][array_rand(['in_transit', 'delivered', 'pending'])],
            'location' => 'Distribution Center - ' . ['Shanghai', 'Los Angeles', 'Rotterdam'][array_rand(['Shanghai', 'Los Angeles', 'Rotterdam'])],
            'estimated_delivery' => Carbon::now()->addDays(rand(3, 14))->toDateTimeString(),
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[SupplyChainConnector] Shipment tracked (mock)", $result);

        return $result;
    }

    protected function syncSuppliersMock(): array
    {
        $suppliers = [];
        $supplierCount = rand(5, 15);

        for ($i = 0; $i < $supplierCount; $i++) {
            $suppliers[] = [
                'id' => uniqid('supplier_', true),
                'name' => 'Supplier ' . ($i + 1),
                'rating' => round(rand(70, 99) + (mt_rand() / mt_getrandmax()), 1),
                'delivery_time' => rand(3, 14),
                'reliability' => round(rand(80, 99) / 100, 2),
            ];
        }

        $result = [
            'action' => 'sync_suppliers',
            'status' => 'completed',
            'suppliers' => $suppliers,
            'supplier_count' => count($suppliers),
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[SupplyChainConnector] Suppliers synced (mock)", $result);

        return $result;
    }

    public function fetch(): array
    {
        return [
            'orders' => $this->orders,
            'shipments' => $this->shipments,
            'fetched_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'orders_count' => count($this->orders),
            'shipments_count' => count($this->shipments),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Supply Chain Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Orders: " . count($this->orders) . "\n";
        $text .= "Shipments: " . count($this->shipments) . "\n";

        return $text;
    }
}

<?php

namespace App\AI\Supplier;

use App\AI\Supplier\Contracts\SupplierAdapterContract;
use App\AI\Supplier\Adapters\Ali1688SupplierAdapter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SupplierAdapterManager
{
    public const TYPE_1688 = '1688';
    public const TYPE_SHOPIFY = 'shopify';
    public const TYPE_WOOCOMMERCE = 'woocommerce';
    public const TYPE_ERP = 'erp';

    protected array $adapters;
    protected array $metadata;

    public function __construct()
    {
        $this->adapters = [];
        $this->metadata = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function getAdapter(string $type): SupplierAdapterContract
    {
        if (isset($this->adapters[$type])) {
            return $this->adapters[$type];
        }

        $adapter = $this->createAdapter($type);
        $this->adapters[$type] = $adapter;

        return $adapter;
    }

    protected function createAdapter(string $type): SupplierAdapterContract
    {
        Log::info("[SupplierAdapterManager] Creating adapter", [
            'type' => $type,
        ]);

        return match ($type) {
            self::TYPE_1688 => new Ali1688SupplierAdapter(),
            self::TYPE_SHOPIFY => $this->createShopifyAdapter(),
            self::TYPE_WOOCOMMERCE => $this->createWooCommerceAdapter(),
            self::TYPE_ERP => $this->createERPAdapter(),
            default => throw new \InvalidArgumentException("Unsupported supplier type: {$type}"),
        };
    }

    protected function createShopifyAdapter(): SupplierAdapterContract
    {
        $adapter = new class extends Adapters\AbstractSupplierAdapter implements SupplierAdapterContract
        {
            public function authenticate(array $credentials): bool
            {
                $this->log("Shopify authentication (mock)", []);
                $this->authenticated = true;
                $this->session['authenticated_at'] = Carbon::now()->toDateTimeString();
                return true;
            }

            public function search(string $keyword): array
            {
                $this->log("Shopify search: {$keyword}", []);
                return [
                    ['product_id' => 'shopify_1', 'title' => "Shopify Product: {$keyword}", 'price' => 19.99, 'stock' => 100, 'platform' => 'shopify'],
                ];
            }

            public function getProduct(string $productId): array
            {
                $this->log("Shopify get product: {$productId}", []);
                return [
                    'product_id' => $productId,
                    'title' => "Shopify Product",
                    'price' => 19.99,
                    'stock' => 100,
                    'platform' => 'shopify',
                    'retrieved_at' => Carbon::now()->toDateTimeString(),
                ];
            }

            public function createPurchaseOrder(array $items): string
            {
                $this->log("Shopify create purchase order", ['item_count' => count($items)]);
                return uniqid('shopify_order_', true);
            }

            public function trackOrder(string $orderId): array
            {
                $this->log("Shopify track order: {$orderId}", []);
                return [
                    'order_id' => $orderId,
                    'status' => 'processing',
                    'platform' => 'shopify',
                    'tracked_at' => Carbon::now()->toDateTimeString(),
                ];
            }

            public function cancelOrder(string $orderId): bool
            {
                $this->log("Shopify cancel order: {$orderId}", []);
                return true;
            }
        };

        return $adapter;
    }

    protected function createWooCommerceAdapter(): SupplierAdapterContract
    {
        $adapter = new class extends Adapters\AbstractSupplierAdapter implements SupplierAdapterContract
        {
            public function authenticate(array $credentials): bool
            {
                $this->log("WooCommerce authentication (mock)", []);
                $this->authenticated = true;
                $this->session['authenticated_at'] = Carbon::now()->toDateTimeString();
                return true;
            }

            public function search(string $keyword): array
            {
                $this->log("WooCommerce search: {$keyword}", []);
                return [
                    ['product_id' => 'woo_1', 'title' => "WooCommerce Product: {$keyword}", 'price' => 24.99, 'stock' => 80, 'platform' => 'woocommerce'],
                ];
            }

            public function getProduct(string $productId): array
            {
                $this->log("WooCommerce get product: {$productId}", []);
                return [
                    'product_id' => $productId,
                    'title' => "WooCommerce Product",
                    'price' => 24.99,
                    'stock' => 80,
                    'platform' => 'woocommerce',
                    'retrieved_at' => Carbon::now()->toDateTimeString(),
                ];
            }

            public function createPurchaseOrder(array $items): string
            {
                $this->log("WooCommerce create purchase order", ['item_count' => count($items)]);
                return uniqid('woo_order_', true);
            }

            public function trackOrder(string $orderId): array
            {
                $this->log("WooCommerce track order: {$orderId}", []);
                return [
                    'order_id' => $orderId,
                    'status' => 'pending',
                    'platform' => 'woocommerce',
                    'tracked_at' => Carbon::now()->toDateTimeString(),
                ];
            }

            public function cancelOrder(string $orderId): bool
            {
                $this->log("WooCommerce cancel order: {$orderId}", []);
                return true;
            }
        };

        return $adapter;
    }

    protected function createERPAdapter(): SupplierAdapterContract
    {
        $adapter = new class extends Adapters\AbstractSupplierAdapter implements SupplierAdapterContract
        {
            public function authenticate(array $credentials): bool
            {
                $this->log("ERP authentication (mock)", []);
                $this->authenticated = true;
                $this->session['authenticated_at'] = Carbon::now()->toDateTimeString();
                return true;
            }

            public function search(string $keyword): array
            {
                $this->log("ERP search: {$keyword}", []);
                return [
                    ['product_id' => 'erp_1', 'title' => "ERP Product: {$keyword}", 'price' => 9.99, 'stock' => 200, 'platform' => 'erp'],
                ];
            }

            public function getProduct(string $productId): array
            {
                $this->log("ERP get product: {$productId}", []);
                return [
                    'product_id' => $productId,
                    'title' => "ERP Product",
                    'price' => 9.99,
                    'stock' => 200,
                    'platform' => 'erp',
                    'retrieved_at' => Carbon::now()->toDateTimeString(),
                ];
            }

            public function createPurchaseOrder(array $items): string
            {
                $this->log("ERP create purchase order", ['item_count' => count($items)]);
                return uniqid('erp_order_', true);
            }

            public function trackOrder(string $orderId): array
            {
                $this->log("ERP track order: {$orderId}", []);
                return [
                    'order_id' => $orderId,
                    'status' => 'confirmed',
                    'platform' => 'erp',
                    'tracked_at' => Carbon::now()->toDateTimeString(),
                ];
            }

            public function cancelOrder(string $orderId): bool
            {
                $this->log("ERP cancel order: {$orderId}", []);
                return true;
            }
        };

        return $adapter;
    }

    public function getRegisteredTypes(): array
    {
        return [
            self::TYPE_1688,
            self::TYPE_SHOPIFY,
            self::TYPE_WOOCOMMERCE,
            self::TYPE_ERP,
        ];
    }

    public function getAdapters(): array
    {
        return $this->adapters;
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

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'registered_types' => $this->getRegisteredTypes(),
            'active_adapters' => array_keys($this->adapters),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Supplier Adapter Manager】\n";
        $text .= "注册类型: " . implode(', ', $this->getRegisteredTypes()) . "\n";
        $text .= "活跃适配器: " . count($this->adapters) . "\n";
        return $text;
    }
}

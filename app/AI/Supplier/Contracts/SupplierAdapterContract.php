<?php

namespace App\AI\Supplier\Contracts;

interface SupplierAdapterContract
{
    public function authenticate(array $credentials): bool;

    public function search(string $keyword): array;

    public function getProduct(string $productId): array;

    public function createPurchaseOrder(array $items): string;

    public function trackOrder(string $orderId): array;

    public function cancelOrder(string $orderId): bool;
}

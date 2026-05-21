<?php

namespace App\AI\Events;

use Carbon\Carbon;

class PurchaseEvent extends FashionEvent
{
    public const PURCHASE_STATUS_COMPLETED = 'completed';
    public const PURCHASE_STATUS_PENDING = 'pending';
    public const PURCHASE_STATUS_CANCELLED = 'cancelled';
    public const PURCHASE_STATUS_RETURNED = 'returned';

    public const PAYMENT_METHOD_CARD = 'card';
    public const PAYMENT_METHOD_PAYPAL = 'paypal';
    public const PAYMENT_METHOD_CASH = 'cash';
    public const PAYMENT_METHOD_CRYPTO = 'crypto';

    public function __construct(
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        parent::__construct(
            self::EVENT_TYPE_PURCHASE,
            $userId,
            $tenantId,
            $payload,
            $metadata
        );
    }

    public static function completePurchase(
        string $userId,
        string $tenantId,
        string $orderId,
        array $items,
        float $totalAmount,
        string $currency,
        string $paymentMethod,
        array $orderData = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'purchase_status' => self::PURCHASE_STATUS_COMPLETED,
                'order_id' => $orderId,
                'items' => $items,
                'total_amount' => $totalAmount,
                'currency' => $currency,
                'payment_method' => $paymentMethod,
                'order_data' => $orderData,
            ],
            $sessionData
        );
    }

    public static function returnPurchase(
        string $userId,
        string $tenantId,
        string $orderId,
        array $returnedItems,
        float $refundAmount,
        string $reason,
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'purchase_status' => self::PURCHASE_STATUS_RETURNED,
                'order_id' => $orderId,
                'returned_items' => $returnedItems,
                'refund_amount' => $refundAmount,
                'return_reason' => $reason,
            ],
            $sessionData
        );
    }

    public function isRepeatPurchase(): bool
    {
        return isset($this->payload['is_repeat']) && $this->payload['is_repeat'] === true;
    }

    public function markAsRepeat(): self
    {
        $this->payload['is_repeat'] = true;
        $this->payload['action'] = 'repeat_purchase';
        return $this;
    }

    public function getOrderId(): ?string
    {
        return $this->payload['order_id'] ?? null;
    }

    public function getTotalAmount(): float
    {
        return $this->payload['total_amount'] ?? 0.0;
    }

    public function getCurrency(): string
    {
        return $this->payload['currency'] ?? 'EUR';
    }

    public function getItems(): array
    {
        return $this->payload['items'] ?? [];
    }

    public function getProductIds(): array
    {
        $items = $this->getItems();
        return array_column($items, 'product_id');
    }

    public function getPurchaseStatus(): string
    {
        return $this->payload['purchase_status'] ?? self::PURCHASE_STATUS_COMPLETED;
    }

    public function getWeight(): int
    {
        if ($this->isRepeatPurchase()) {
            return self::WEIGHTS['repeat_purchase'];
        }
        return self::WEIGHTS['purchase'];
    }
}

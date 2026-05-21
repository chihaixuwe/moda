<?php

namespace App\AI\Events;

use Carbon\Carbon;

class BehaviorEvent extends FashionEvent
{
    public const BEHAVIOR_VIEW = 'view';
    public const BEHAVIOR_CLICK = 'click';
    public const BEHAVIOR_LIKE = 'like';
    public const BEHAVIOR_SAVE = 'save';
    public const BEHAVIOR_SHARE = 'share';
    public const BEHAVIOR_ADD_TO_CART = 'add_to_cart';
    public const BEHAVIOR_REMOVE_FROM_CART = 'remove_from_cart';

    public function __construct(
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        parent::__construct(
            self::EVENT_TYPE_BEHAVIOR,
            $userId,
            $tenantId,
            $payload,
            $metadata
        );
    }

    public static function viewProduct(
        string $userId,
        string $tenantId,
        string $productId,
        array $productData = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'action' => self::BEHAVIOR_VIEW,
                'product_id' => $productId,
                'product_data' => $productData,
            ],
            $sessionData
        );
    }

    public static function likeProduct(
        string $userId,
        string $tenantId,
        string $productId,
        array $productData = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'action' => self::BEHAVIOR_LIKE,
                'product_id' => $productId,
                'product_data' => $productData,
            ],
            $sessionData
        );
    }

    public static function saveProduct(
        string $userId,
        string $tenantId,
        string $productId,
        array $productData = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'action' => self::BEHAVIOR_SAVE,
                'product_id' => $productId,
                'product_data' => $productData,
            ],
            $sessionData
        );
    }

    public static function addToCart(
        string $userId,
        string $tenantId,
        string $productId,
        int $quantity,
        string $size = null,
        string $color = null,
        array $productData = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'action' => self::BEHAVIOR_ADD_TO_CART,
                'product_id' => $productId,
                'quantity' => $quantity,
                'size' => $size,
                'color' => $color,
                'product_data' => $productData,
            ],
            $sessionData
        );
    }

    public function getProductId(): ?string
    {
        return $this->payload['product_id'] ?? null;
    }

    public function getAction(): string
    {
        return $this->payload['action'] ?? 'unknown';
    }
}

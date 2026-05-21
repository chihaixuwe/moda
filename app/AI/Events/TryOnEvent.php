<?php

namespace App\AI\Events;

use Carbon\Carbon;

class TryOnEvent extends FashionEvent
{
    public const TRY_ON_TYPE_VIRTUAL = 'virtual';
    public const TRY_ON_TYPE_AR = 'ar';
    public const TRY_ON_TYPE_PHYSICAL = 'physical';

    public const FIT_RATING_TOO_SMALL = 'too_small';
    public const FIT_RATING_SMALL = 'small';
    public const FIT_RATING_PERFECT = 'perfect';
    public const FIT_RATING_LARGE = 'large';
    public const FIT_RATING_TOO_LARGE = 'too_large';

    public function __construct(
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        parent::__construct(
            self::EVENT_TYPE_TRY_ON,
            $userId,
            $tenantId,
            $payload,
            $metadata
        );
    }

    public static function virtualTryOn(
        string $userId,
        string $tenantId,
        string $productId,
        string $size,
        string $color,
        array $productData = [],
        array $userMeasurements = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'try_on_type' => self::TRY_ON_TYPE_VIRTUAL,
                'product_id' => $productId,
                'size' => $size,
                'color' => $color,
                'product_data' => $productData,
                'user_measurements' => $userMeasurements,
            ],
            $sessionData
        );
    }

    public static function arTryOn(
        string $userId,
        string $tenantId,
        string $productId,
        string $size,
        string $color,
        array $productData = [],
        array $arMetrics = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'try_on_type' => self::TRY_ON_TYPE_AR,
                'product_id' => $productId,
                'size' => $size,
                'color' => $color,
                'product_data' => $productData,
                'ar_metrics' => $arMetrics,
            ],
            $sessionData
        );
    }

    public function withFitRating(string $rating, string $comment = ''): self
    {
        $this->payload['fit_rating'] = $rating;
        $this->payload['fit_comment'] = $comment;
        return $this;
    }

    public function withDuration(int $seconds): self
    {
        $this->payload['duration_seconds'] = $seconds;
        return $this;
    }

    public function withScreenshots(array $screenshots): self
    {
        $this->payload['screenshots'] = $screenshots;
        return $this;
    }

    public function getProductId(): ?string
    {
        return $this->payload['product_id'] ?? null;
    }

    public function getSize(): ?string
    {
        return $this->payload['size'] ?? null;
    }

    public function getColor(): ?string
    {
        return $this->payload['color'] ?? null;
    }

    public function getTryOnType(): string
    {
        return $this->payload['try_on_type'] ?? self::TRY_ON_TYPE_VIRTUAL;
    }

    public function getFitRating(): ?string
    {
        return $this->payload['fit_rating'] ?? null;
    }
}

<?php

namespace App\AI\Events;

use Carbon\Carbon;

class TrendCaptureEvent extends FashionEvent
{
    public const TREND_SOURCE_INSTAGRAM = 'instagram';
    public const TREND_SOURCE_TIKTOK = 'tiktok';
    public const TREND_SOURCE_PINTEREST = 'pinterest';
    public const TREND_SOURCE_VOGUE = 'vogue';
    public const TREND_SOURCE_RUNWAY = 'runway';
    public const TREND_SOURCE_STREET = 'street';
    public const TREND_SOURCE_INTERNAL = 'internal';

    public const TREND_CATEGORY_COLOR = 'color';
    public const TREND_CATEGORY_STYLE = 'style';
    public const TREND_CATEGORY_FABRIC = 'fabric';
    public const TREND_CATEGORY_SILHOUETTE = 'silhouette';
    public const TREND_CATEGORY_ACCESSORY = 'accessory';
    public const TREND_CATEGORY_BRAND = 'brand';

    public const TREND_MOMENTUM_EMERGING = 'emerging';
    public const TREND_MOMENTUM_GROWING = 'growing';
    public const TREND_MOMENTUM_PEAK = 'peak';
    public const TREND_MOMENTUM_DECLINING = 'declining';

    public function __construct(
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        parent::__construct(
            self::EVENT_TYPE_TREND_CAPTURE,
            $userId,
            $tenantId,
            $payload,
            $metadata
        );
    }

    public static function captureFromSocial(
        string $tenantId,
        string $source,
        string $trendName,
        string $category,
        array $trendData = [],
        float $confidence = 0.0,
        array $sessionData = []
    ): self {
        return new self(
            'system_trend_agent',
            $tenantId,
            [
                'trend_source' => $source,
                'trend_name' => $trendName,
                'trend_category' => $category,
                'trend_data' => $trendData,
                'confidence' => $confidence,
            ],
            $sessionData
        );
    }

    public static function captureFromRunway(
        string $tenantId,
        string $designer,
        string $season,
        string $year,
        array $trends,
        array $sessionData = []
    ): self {
        return new self(
            'system_trend_agent',
            $tenantId,
            [
                'trend_source' => self::TREND_SOURCE_RUNWAY,
                'designer' => $designer,
                'season' => $season,
                'year' => $year,
                'trends' => $trends,
            ],
            $sessionData
        );
    }

    public static function captureInternal(
        string $tenantId,
        string $category,
        array $hotProducts,
        array $risingStyles,
        array $sessionData = []
    ): self {
        return new self(
            'system_trend_agent',
            $tenantId,
            [
                'trend_source' => self::TREND_SOURCE_INTERNAL,
                'trend_category' => $category,
                'hot_products' => $hotProducts,
                'rising_styles' => $risingStyles,
            ],
            $sessionData
        );
    }

    public function withMomentum(string $momentum, float $velocity = 0.0): self
    {
        $this->payload['trend_momentum'] = $momentum;
        $this->payload['velocity_score'] = $velocity;
        return $this;
    }

    public function withRegion(string $region): self
    {
        $this->payload['region'] = $region;
        return $this;
    }

    public function withColors(array $colors): self
    {
        $this->payload['colors'] = $colors;
        return $this;
    }

    public function withTags(array $tags): self
    {
        $this->payload['tags'] = $tags;
        return $this;
    }

    public function withRelatedProducts(array $productIds): self
    {
        $this->payload['related_product_ids'] = $productIds;
        return $this;
    }

    public function getTrendName(): ?string
    {
        return $this->payload['trend_name'] ?? null;
    }

    public function getTrendSource(): string
    {
        return $this->payload['trend_source'] ?? self::TREND_SOURCE_INTERNAL;
    }

    public function getTrendCategory(): string
    {
        return $this->payload['trend_category'] ?? self::TREND_CATEGORY_STYLE;
    }

    public function getMomentum(): string
    {
        return $this->payload['trend_momentum'] ?? self::TREND_MOMENTUM_EMERGING;
    }

    public function getConfidence(): float
    {
        return $this->payload['confidence'] ?? 0.0;
    }

    public function getTrendData(): array
    {
        return $this->payload['trend_data'] ?? [];
    }

    public function getColors(): array
    {
        return $this->payload['colors'] ?? [];
    }

    public function getRelatedProductIds(): array
    {
        return $this->payload['related_product_ids'] ?? [];
    }

    public function isEmerging(): bool
    {
        return $this->getMomentum() === self::TREND_MOMENTUM_EMERGING;
    }

    public function isPeak(): bool
    {
        return $this->getMomentum() === self::TREND_MOMENTUM_PEAK;
    }
}

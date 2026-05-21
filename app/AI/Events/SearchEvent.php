<?php

namespace App\AI\Events;

use Carbon\Carbon;

class SearchEvent extends FashionEvent
{
    public const SEARCH_TYPE_TEXT = 'text';
    public const SEARCH_TYPE_IMAGE = 'image';
    public const SEARCH_TYPE_VOICE = 'voice';
    public const SEARCH_TYPE_FILTER = 'filter';

    public function __construct(
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        parent::__construct(
            self::EVENT_TYPE_SEARCH,
            $userId,
            $tenantId,
            $payload,
            $metadata
        );
    }

    public static function textSearch(
        string $userId,
        string $tenantId,
        string $query,
        array $filters = [],
        array $results = [],
        int $resultCount = 0,
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'search_type' => self::SEARCH_TYPE_TEXT,
                'query' => $query,
                'filters' => $filters,
                'results' => $results,
                'result_count' => $resultCount,
            ],
            $sessionData
        );
    }

    public static function imageSearch(
        string $userId,
        string $tenantId,
        string $imageUrl,
        array $imageFeatures = [],
        array $results = [],
        int $resultCount = 0,
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'search_type' => self::SEARCH_TYPE_IMAGE,
                'image_url' => $imageUrl,
                'image_features' => $imageFeatures,
                'results' => $results,
                'result_count' => $resultCount,
            ],
            $sessionData
        );
    }

    public static function filterSearch(
        string $userId,
        string $tenantId,
        array $filters,
        array $results = [],
        int $resultCount = 0,
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'search_type' => self::SEARCH_TYPE_FILTER,
                'filters' => $filters,
                'results' => $results,
                'result_count' => $resultCount,
            ],
            $sessionData
        );
    }

    public function withClickedResult(string $productId, int $position): self
    {
        $this->payload['clicked_result'] = [
            'product_id' => $productId,
            'position' => $position,
        ];
        return $this;
    }

    public function withDuration(int $seconds): self
    {
        $this->payload['search_duration_seconds'] = $seconds;
        return $this;
    }

    public function withRefinements(array $refinements): self
    {
        $this->payload['refinements'] = $refinements;
        return $this;
    }

    public function getQuery(): ?string
    {
        return $this->payload['query'] ?? null;
    }

    public function getSearchType(): string
    {
        return $this->payload['search_type'] ?? self::SEARCH_TYPE_TEXT;
    }

    public function getFilters(): array
    {
        return $this->payload['filters'] ?? [];
    }

    public function getResultCount(): int
    {
        return $this->payload['result_count'] ?? 0;
    }

    public function hasResults(): bool
    {
        return $this->getResultCount() > 0;
    }

    public function getClickedResult(): ?array
    {
        return $this->payload['clicked_result'] ?? null;
    }

    public function getClickedProductId(): ?string
    {
        $clicked = $this->getClickedResult();
        return $clicked['product_id'] ?? null;
    }
}

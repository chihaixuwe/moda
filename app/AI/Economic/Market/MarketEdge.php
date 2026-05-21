<?php

namespace App\AI\Economic\Market;

use Carbon\Carbon;

class MarketEdge
{
    public const TYPE_TRADE = 'trade';
    public const TYPE_DEPENDENCY = 'dependency';
    public const TYPE_COMPETITION = 'competition';
    public const TYPE_COLLABORATION = 'collaboration';

    protected string $edgeId;
    protected string $fromNodeId;
    protected string $toNodeId;
    protected string $type;
    protected array $weights;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        string $fromNodeId,
        string $toNodeId,
        string $type,
        array $weights = [],
        array $metadata = []
    ) {
        $this->edgeId = uniqid('edge_', true);
        $this->fromNodeId = $fromNodeId;
        $this->toNodeId = $toNodeId;
        $this->type = $type;
        $this->weights = array_merge([
            'price' => 0.0,
            'volume' => 0.0,
            'risk' => 0.0,
            'strength' => 0.5,
        ], $weights);
        $this->metadata = $metadata;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        string $fromNodeId,
        string $toNodeId,
        string $type,
        array $weights = [],
        array $metadata = []
    ): self {
        return new self($fromNodeId, $toNodeId, $type, $weights, $metadata);
    }

    public static function makeTrade(
        string $fromNodeId,
        string $toNodeId,
        float $price,
        float $volume,
        array $metadata = []
    ): self {
        return self::make($fromNodeId, $toNodeId, self::TYPE_TRADE, [
            'price' => $price,
            'volume' => $volume,
        ], $metadata);
    }

    public static function makeDependency(
        string $fromNodeId,
        string $toNodeId,
        float $strength,
        array $metadata = []
    ): self {
        return self::make($fromNodeId, $toNodeId, self::TYPE_DEPENDENCY, [
            'strength' => $strength,
        ], $metadata);
    }

    public static function makeCompetition(
        string $fromNodeId,
        string $toNodeId,
        float $intensity,
        array $metadata = []
    ): self {
        return self::make($fromNodeId, $toNodeId, self::TYPE_COMPETITION, [
            'strength' => $intensity,
        ], $metadata);
    }

    public function getEdgeId(): string
    {
        return $this->edgeId;
    }

    public function getFromNodeId(): string
    {
        return $this->fromNodeId;
    }

    public function getToNodeId(): string
    {
        return $this->toNodeId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getWeights(): array
    {
        return $this->weights;
    }

    public function getWeight(string $key, $default = 0.0)
    {
        return $this->weights[$key] ?? $default;
    }

    public function setWeight(string $key, $value): self
    {
        $this->weights[$key] = $value;
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getPrice(): float
    {
        return $this->weights['price'] ?? 0.0;
    }

    public function getVolume(): float
    {
        return $this->weights['volume'] ?? 0.0;
    }

    public function getRisk(): float
    {
        return $this->weights['risk'] ?? 0.0;
    }

    public function getStrength(): float
    {
        return $this->weights['strength'] ?? 0.5;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function isTrade(): bool
    {
        return $this->type === self::TYPE_TRADE;
    }

    public function isDependency(): bool
    {
        return $this->type === self::TYPE_DEPENDENCY;
    }

    public function isCompetition(): bool
    {
        return $this->type === self::TYPE_COMPETITION;
    }

    public function connects(string $nodeId1, string $nodeId2): bool
    {
        return ($this->fromNodeId === $nodeId1 && $this->toNodeId === $nodeId2) ||
               ($this->fromNodeId === $nodeId2 && $this->toNodeId === $nodeId1);
    }

    public function toArray(): array
    {
        return [
            'edge_id' => $this->edgeId,
            'from_node_id' => $this->fromNodeId,
            'to_node_id' => $this->toNodeId,
            'type' => $this->type,
            'weights' => $this->weights,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $typeIcons = [
            self::TYPE_TRADE => '💱',
            self::TYPE_DEPENDENCY => '🔗',
            self::TYPE_COMPETITION => '⚔️',
            self::TYPE_COLLABORATION => '🤝',
        ];

        $icon = $typeIcons[$this->type] ?? '➡️';
        $price = $this->getPrice();
        $volume = $this->getVolume();
        $strength = $this->getStrength() * 100;

        return "{$icon} {$this->fromNodeId} → {$this->toNodeId} | " .
               ($price > 0 ? "Price: ¥{$price} | " : '') .
               ($volume > 0 ? "Volume: {$volume} | " : '') .
               "Strength: {$strength}%";
    }
}

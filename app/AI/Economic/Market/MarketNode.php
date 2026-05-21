<?php

namespace App\AI\Economic\Market;

use Carbon\Carbon;

class MarketNode
{
    public const TYPE_COMPANY = 'company';
    public const TYPE_SUPPLIER = 'supplier';
    public const TYPE_CONSUMER = 'consumer';
    public const TYPE_PLATFORM = 'platform';
    public const TYPE_LOGISTICS = 'logistics';

    protected string $nodeId;
    protected string $type;
    protected string $name;
    protected array $attributes;
    protected array $state;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        string $type,
        string $name,
        array $attributes = [],
        array $state = []
    ) {
        $this->nodeId = uniqid('node_', true);
        $this->type = $type;
        $this->name = $name;
        $this->attributes = $attributes;
        $this->state = array_merge([
            'health_score' => 100.0,
            'activity_level' => 50.0,
            'risk_level' => 0.0,
        ], $state);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        string $type,
        string $name,
        array $attributes = [],
        array $state = []
    ): self {
        return new self($type, $name, $attributes, $state);
    }

    public static function makeCompany(string $name, array $attributes = []): self
    {
        return self::make(self::TYPE_COMPANY, $name, $attributes);
    }

    public static function makeSupplier(string $name, array $attributes = []): self
    {
        return self::make(self::TYPE_SUPPLIER, $name, $attributes);
    }

    public static function makeConsumer(string $name, array $attributes = []): self
    {
        return self::make(self::TYPE_CONSUMER, $name, $attributes);
    }

    public function getNodeId(): string
    {
        return $this->nodeId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $key, $default = null)
    {
        return $this->attributes[$key] ?? $default;
    }

    public function setAttribute(string $key, $value): self
    {
        $this->attributes[$key] = $value;
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getState(): array
    {
        return $this->state;
    }

    public function getStateValue(string $key, $default = null)
    {
        return $this->state[$key] ?? $default;
    }

    public function setStateValue(string $key, $value): self
    {
        $this->state[$key] = $value;
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getHealthScore(): float
    {
        return $this->state['health_score'] ?? 100.0;
    }

    public function setHealthScore(float $score): self
    {
        $this->state['health_score'] = max(0, min(100, $score));
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function isCompany(): bool
    {
        return $this->type === self::TYPE_COMPANY;
    }

    public function isSupplier(): bool
    {
        return $this->type === self::TYPE_SUPPLIER;
    }

    public function isConsumer(): bool
    {
        return $this->type === self::TYPE_CONSUMER;
    }

    public function toArray(): array
    {
        return [
            'node_id' => $this->nodeId,
            'type' => $this->type,
            'name' => $this->name,
            'attributes' => $this->attributes,
            'state' => $this->state,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $typeIcons = [
            self::TYPE_COMPANY => '🏭',
            self::TYPE_SUPPLIER => '🏪',
            self::TYPE_CONSUMER => '👤',
            self::TYPE_PLATFORM => '🌐',
            self::TYPE_LOGISTICS => '🚚',
        ];

        $icon = $typeIcons[$this->type] ?? '🔹';
        $health = $this->getHealthScore();

        return "{$icon} [{$this->nodeId}] {$this->name} | Health: {$health}%";
    }
}

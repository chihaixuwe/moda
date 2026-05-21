<?php

namespace App\AI\Civilization\World;

use Carbon\Carbon;

class WorldResource
{
    public const TYPE_RAW_MATERIAL = 'raw_material';
    public const TYPE_ENERGY = 'energy';
    public const TYPE_CAPITAL = 'capital';
    public const TYPE_LABOR = 'labor';
    public const TYPE_TECHNOLOGY = 'technology';

    protected string $resourceId;
    protected string $type;
    protected string $name;
    protected float $totalAmount;
    protected float $availableAmount;
    protected float $price;
    protected float $extractionRate;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        string $type,
        string $name,
        float $totalAmount,
        float $availableAmount = null,
        float $price = 0.0,
        array $metadata = []
    ) {
        $this->resourceId = uniqid('resource_', true);
        $this->type = $type;
        $this->name = $name;
        $this->totalAmount = $totalAmount;
        $this->availableAmount = $availableAmount ?? $totalAmount;
        $this->price = $price;
        $this->extractionRate = 0.01;
        $this->metadata = $metadata;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        string $type,
        string $name,
        float $totalAmount,
        float $availableAmount = null,
        float $price = 0.0,
        array $metadata = []
    ): self {
        return new self($type, $name, $totalAmount, $availableAmount, $price, $metadata);
    }

    public static function makeRawMaterial(string $name, float $total, float $price = 0.0): self
    {
        return self::make(self::TYPE_RAW_MATERIAL, $name, $total, null, $price);
    }

    public static function makeEnergy(string $name, float $total, float $price = 0.0): self
    {
        return self::make(self::TYPE_ENERGY, $name, $total, null, $price);
    }

    public static function makeCapital(float $total, float $available = null): self
    {
        return self::make(self::TYPE_CAPITAL, 'Global Capital', $total, $available, 1.0);
    }

    public function getResourceId(): string
    {
        return $this->resourceId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTotalAmount(): float
    {
        return $this->totalAmount;
    }

    public function getAvailableAmount(): float
    {
        return $this->availableAmount;
    }

    public function setAvailableAmount(float $amount): self
    {
        $this->availableAmount = max(0, min($this->totalAmount, $amount));
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): self
    {
        $this->price = max(0, $price);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getExtractionRate(): float
    {
        return $this->extractionRate;
    }

    public function setExtractionRate(float $rate): self
    {
        $this->extractionRate = max(0, min(1, $rate));
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getUtilizationRate(): float
    {
        if ($this->totalAmount <= 0) {
            return 0.0;
        }
        return 1 - ($this->availableAmount / $this->totalAmount);
    }

    public function isScarce(): bool
    {
        return $this->getUtilizationRate() > 0.8;
    }

    public function isAbundant(): bool
    {
        return $this->getUtilizationRate() < 0.3;
    }

    public function extract(float $amount): float
    {
        $actualExtracted = min($amount, $this->availableAmount);
        $this->availableAmount -= $actualExtracted;
        $this->updatedAt = Carbon::now();
        return $actualExtracted;
    }

    public function replenish(float $amount): self
    {
        $this->availableAmount = min($this->totalAmount, $this->availableAmount + $amount);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function toArray(): array
    {
        return [
            'resource_id' => $this->resourceId,
            'type' => $this->type,
            'name' => $this->name,
            'total_amount' => $this->totalAmount,
            'available_amount' => $this->availableAmount,
            'utilization_rate' => $this->getUtilizationRate(),
            'price' => $this->price,
            'extraction_rate' => $this->extractionRate,
            'is_scarce' => $this->isScarce(),
            'is_abundant' => $this->isAbundant(),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $utilization = $this->getUtilizationRate() * 100;
        $statusIcon = $this->isScarce() ? '⚠️' : ($this->isAbundant() ? '✅' : '➖');

        return "{$statusIcon} [{$this->resourceId}] {$this->name} | " .
               "Available: " . number_format($this->availableAmount, 2) . " / " . number_format($this->totalAmount, 2) . " | " .
               "Utilization: " . number_format($utilization, 1) . "% | " .
               "Price: ¥" . number_format($this->price, 2);
    }
}

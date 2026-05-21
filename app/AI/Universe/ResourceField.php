<?php

namespace App\AI\Universe;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ResourceField
{
    protected string $fieldId;
    protected array $resources;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const RESOURCE_ENERGY = 'energy';
    public const RESOURCE_MINERALS = 'minerals';
    public const RESOURCE_CAPITAL = 'capital';
    public const RESOURCE_LABOR = 'labor';
    public const RESOURCE_TECHNOLOGY = 'technology';

    public function __construct(array $config = [])
    {
        $this->fieldId = uniqid('resource_field_', true);
        $this->resources = $this->initializeResources();
        $this->config = array_merge([
            'regeneration_rate' => 0.01,
            'depletion_rate' => 0.02,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getFieldId(): string
    {
        return $this->fieldId;
    }

    protected function initializeResources(): array
    {
        return [
            self::RESOURCE_ENERGY => [
                'total' => 1000.0,
                'available' => 1000.0,
                'regeneration' => 10.0,
                'scarcity' => 0.0,
            ],
            self::RESOURCE_MINERALS => [
                'total' => 500.0,
                'available' => 500.0,
                'regeneration' => 5.0,
                'scarcity' => 0.0,
            ],
            self::RESOURCE_CAPITAL => [
                'total' => 10000.0,
                'available' => 10000.0,
                'regeneration' => 100.0,
                'scarcity' => 0.0,
            ],
            self::RESOURCE_LABOR => [
                'total' => 1000.0,
                'available' => 1000.0,
                'regeneration' => 10.0,
                'scarcity' => 0.0,
            ],
            self::RESOURCE_TECHNOLOGY => [
                'total' => 100.0,
                'available' => 100.0,
                'regeneration' => 2.0,
                'scarcity' => 0.0,
            ],
        ];
    }

    public function update(array $universe): void
    {
        Log::info("[ResourceField] Updating resource field", [
            'field_id' => $this->fieldId,
        ]);

        foreach ($this->resources as $type => &$resource) {
            $resource['available'] += $resource['regeneration'] * $this->config['regeneration_rate'];
            $resource['available'] = min($resource['total'], $resource['available']);
            $resource['scarcity'] = 1 - ($resource['available'] / $resource['total']);
            $resource['scarcity'] = max(0.0, min(1.0, $resource['scarcity']));
        }

        $this->updatedAt = Carbon::now();

        Log::info("[ResourceField] Resource field updated", [
            'field_id' => $this->fieldId,
        ]);
    }

    public function consume(string $resourceType, float $amount): bool
    {
        if (!isset($this->resources[$resourceType])) {
            return false;
        }

        $resource = &$this->resources[$resourceType];

        if ($resource['available'] < $amount) {
            return false;
        }

        $resource['available'] -= $amount;
        $resource['scarcity'] = 1 - ($resource['available'] / $resource['total']);
        $this->updatedAt = Carbon::now();

        return true;
    }

    public function getResource(string $resourceType): ?array
    {
        return $this->resources[$resourceType] ?? null;
    }

    public function getResources(): array
    {
        return $this->resources;
    }

    public function getScarcityIndex(): float
    {
        $totalScarcity = 0;
        $count = count($this->resources);

        foreach ($this->resources as $resource) {
            $totalScarcity += $resource['scarcity'];
        }

        return $count > 0 ? $totalScarcity / $count : 0;
    }

    public function toArray(): array
    {
        return [
            'field_id' => $this->fieldId,
            'resources' => $this->resources,
            'scarcity_index' => $this->getScarcityIndex(),
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Resource Field】\n";
        $text .= "Field ID: {$this->fieldId}\n";
        $text .= "Scarcity Index: " . ($this->getScarcityIndex() * 100) . "%\n\n";

        foreach ($this->resources as $type => $resource) {
            $text .= "  {$type}:\n";
            $text .= "    Available: " . number_format($resource['available'], 2) . " / " . number_format($resource['total'], 2) . "\n";
            $text .= "    Scarcity: " . ($resource['scarcity'] * 100) . "%\n";
        }

        return $text;
    }
}

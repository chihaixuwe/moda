<?php

namespace App\AI\MetaCivilization\Coordination;

use Illuminate\Support\Facades\Log;

class PlanetaryCoordinationMesh
{
    protected string $meshId;
    protected array $regions;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->meshId = uniqid('planetary_coordination_', true);
        $this->regions = [];
        $this->config = array_merge([
            'consensus_threshold' => 0.6,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerRegion(string $regionId, array $metadata = []): void
    {
        $this->regions[$regionId] = array_merge(['region_id' => $regionId], $metadata);
        Log::info('[PlanetaryCoordinationMesh] Region registered', ['region_id' => $regionId]);
    }

    public function getRegions(): array
    {
        return array_values($this->regions);
    }
}

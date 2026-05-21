<?php

namespace App\AI\MetaCivilization\Coordination;

use Illuminate\Support\Facades\Log;

class GlobalResourceEquilibrium
{
    protected string $equilibriumId;
    protected array $resources;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->equilibriumId = uniqid('global_resource_equilibrium_', true);
        $this->resources = [];
        $this->config = array_merge([
            'equilibrium_tolerance' => 0.1,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function updateResource(string $resourceId, float $value): void
    {
        $this->resources[$resourceId] = [
            'resource_id' => $resourceId,
            'value' => $value,
            'updated_at' => now()->toDateTimeString(),
        ];
        Log::info('[GlobalResourceEquilibrium] Resource updated', ['resource_id' => $resourceId, 'value' => $value]);
    }

    public function getResources(): array
    {
        return array_values($this->resources);
    }
}

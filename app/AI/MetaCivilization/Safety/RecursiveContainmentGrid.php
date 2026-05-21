<?php

namespace App\AI\MetaCivilization\Safety;

use Illuminate\Support\Facades\Log;

class RecursiveContainmentGrid
{
    protected string $gridId;
    protected array $layers;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->gridId = uniqid('recursive_containment_', true);
        $this->layers = [];
        $this->config = array_merge([
            'containment_depth' => 5,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function addLayer(string $layerId, array $definition): void
    {
        $this->layers[$layerId] = array_merge(['layer_id' => $layerId], $definition);
        Log::info('[RecursiveContainmentGrid] Layer added', ['layer_id' => $layerId]);
    }

    public function getGrid(): array
    {
        return array_values($this->layers);
    }
}

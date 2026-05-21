<?php

namespace App\AI\Infrastructure;

class ModelRegistry
{
    protected array $models = [];

    public function registerModel(string $name, array $metadata): void
    {
        $this->models[$name] = $metadata;
    }

    public function getModel(string $name): ?array
    {
        return $this->models[$name] ?? null;
    }

    public function listModels(): array
    {
        return $this->models;
    }

    public function removeModel(string $name): void
    {
        unset($this->models[$name]);
    }
}

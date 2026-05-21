<?php

namespace App\AI\LLM\Ollama;

class OllamaModelRegistry
{
    protected array $models = [];

    public function registerModel(string $name, array $config): void
    {
        $this->models[$name] = $config;
    }

    public function getModel(string $name): ?array
    {
        return $this->models[$name] ?? null;
    }

    public function listModels(): array
    {
        return $this->models;
    }
}

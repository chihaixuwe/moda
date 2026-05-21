<?php

namespace App\AI\Infrastructure;

class AIProviderManager
{
    protected array $providers = [];
    protected ?string $defaultProvider = null;

    public function registerProvider(string $key, array $config): void
    {
        $this->providers[$key] = $config;

        if ($this->defaultProvider === null) {
            $this->defaultProvider = $key;
        }
    }

    public function getProvider(string $key): ?array
    {
        return $this->providers[$key] ?? null;
    }

    public function getDefaultProvider(): ?array
    {
        if ($this->defaultProvider === null) {
            return null;
        }

        return $this->providers[$this->defaultProvider] ?? null;
    }

    public function listProviders(): array
    {
        return $this->providers;
    }

    public function setDefaultProvider(string $key): void
    {
        if (!isset($this->providers[$key])) {
            throw new \InvalidArgumentException("Provider {$key} is not registered.");
        }

        $this->defaultProvider = $key;
    }
}

<?php

namespace App\AI\Infrastructure;

class GPUResourceManager
{
    protected array $resources = [];

    public function addResource(string $id, array $specs): void
    {
        $this->resources[$id] = array_merge($specs, [
            'allocated' => false,
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    public function listResources(): array
    {
        return $this->resources;
    }

    public function allocateResource(string $id): bool
    {
        if (!isset($this->resources[$id]) || $this->resources[$id]['allocated']) {
            return false;
        }

        $this->resources[$id]['allocated'] = true;
        $this->resources[$id]['updated_at'] = now()->toDateTimeString();

        return true;
    }

    public function releaseResource(string $id): bool
    {
        if (!isset($this->resources[$id]) || !$this->resources[$id]['allocated']) {
            return false;
        }

        $this->resources[$id]['allocated'] = false;
        $this->resources[$id]['updated_at'] = now()->toDateTimeString();

        return true;
    }
}

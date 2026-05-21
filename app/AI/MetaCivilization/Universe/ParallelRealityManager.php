<?php

namespace App\AI\MetaCivilization\Universe;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ParallelRealityManager
{
    protected string $managerId;
    protected array $realities;
    protected array $config;
    protected Carbon $createdAt;

    public function __construct(array $config = [])
    {
        $this->managerId = uniqid('parallel_reality_', true);
        $this->config = array_merge([
            'max_reality_count' => 10000,
        ], $config);
        $this->realities = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerReality(string $id, array $metadata = []): void
    {
        if (count($this->realities) >= $this->config['max_reality_count']) {
            Log::warning('[ParallelRealityManager] Max reality count reached', ['limit' => $this->config['max_reality_count']]);
            return;
        }

        $this->realities[$id] = array_merge(["reality_id" => $id, "created_at" => Carbon::now()->toDateTimeString()], $metadata);
        Log::info('[ParallelRealityManager] Reality registered', ['reality_id' => $id]);
    }

    public function getReality(string $id): ?array
    {
        return $this->realities[$id] ?? null;
    }

    public function listRealities(): array
    {
        return array_values($this->realities);
    }

    public function retireReality(string $id): bool
    {
        if (!isset($this->realities[$id])) {
            return false;
        }

        $this->realities[$id]['status'] = 'retired';
        Log::info('[ParallelRealityManager] Reality retired', ['reality_id' => $id]);

        return true;
    }
}

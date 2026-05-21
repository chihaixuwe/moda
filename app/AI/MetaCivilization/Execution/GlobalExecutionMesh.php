<?php

namespace App\AI\MetaCivilization\Execution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GlobalExecutionMesh
{
    protected string $meshId;
    protected array $nodes;
    protected array $config;
    protected Carbon $createdAt;

    public function __construct(array $config = [])
    {
        $this->meshId = uniqid('global_execution_mesh_', true);
        $this->config = array_merge([
            'delivery_latency_threshold' => 0.5,
        ], $config);
        $this->nodes = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerNode(string $nodeId, array $metadata = []): void
    {
        $this->nodes[$nodeId] = array_merge(['node_id' => $nodeId, 'registered_at' => Carbon::now()->toDateTimeString()], $metadata);
        Log::info('[GlobalExecutionMesh] Node registered', ['node_id' => $nodeId]);
    }

    public function routeTask(string $source, string $target, array $task): array
    {
        $route = [
            'source' => $source,
            'target' => $target,
            'task' => $task,
            'routed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info('[GlobalExecutionMesh] Task routed', $route);

        return $route;
    }

    public function getNodes(): array
    {
        return array_values($this->nodes);
    }
}

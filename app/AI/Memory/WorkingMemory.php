<?php

namespace App\AI\Memory;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class WorkingMemory
{
    protected string $prefix = 'working_memory:';
    protected int $defaultTtl = 3600;

    public function storeTask(string $taskId, array $taskData, int $ttl = null): array
    {
        $key = $this->prefix . 'task:' . $taskId;
        Cache::store('redis')->put($key, $taskData, $ttl ?? $this->defaultTtl);

        return [
            'success' => true,
            'task_id' => $taskId,
            'ttl' => $ttl ?? $this->defaultTtl,
        ];
    }

    public function getTask(string $taskId): ?array
    {
        $key = $this->prefix . 'task:' . $taskId;
        return Cache::store('redis')->get($key);
    }

    public function storeContext(string $contextId, array $contextData, int $ttl = null): array
    {
        $key = $this->prefix . 'context:' . $contextId;
        Cache::store('redis')->put($key, $contextData, $ttl ?? $this->defaultTtl);

        return [
            'success' => true,
            'context_id' => $contextId,
            'ttl' => $ttl ?? $this->defaultTtl,
        ];
    }

    public function getContext(string $contextId): ?array
    {
        $key = $this->prefix . 'context:' . $contextId;
        return Cache::store('redis')->get($key);
    }

    public function storeRuntimeState(string $runtimeId, array $state, int $ttl = null): array
    {
        $key = $this->prefix . 'runtime:' . $runtimeId;
        Cache::store('redis')->put($key, $state, $ttl ?? $this->defaultTtl);

        return [
            'success' => true,
            'runtime_id' => $runtimeId,
            'ttl' => $ttl ?? $this->defaultTtl,
        ];
    }

    public function getRuntimeState(string $runtimeId): ?array
    {
        $key = $this->prefix . 'runtime:' . $runtimeId;
        return Cache::store('redis')->get($key);
    }

    public function updateRuntimeState(string $runtimeId, array $updates): array
    {
        $currentState = $this->getRuntimeState($runtimeId) ?? [];
        $newState = array_merge($currentState, $updates);

        return $this->storeRuntimeState($runtimeId, $newState);
    }

    public function pushToPipeline(string $pipelineId, array $item): array
    {
        $key = $this->prefix . 'pipeline:' . $pipelineId;
        Redis::rpush($key, json_encode($item));

        return [
            'success' => true,
            'pipeline_id' => $pipelineId,
            'item' => $item,
        ];
    }

    public function popFromPipeline(string $pipelineId): ?array
    {
        $key = $this->prefix . 'pipeline:' . $pipelineId;
        $item = Redis::lpop($key);

        if ($item === null) {
            return null;
        }

        return json_decode($item, true);
    }

    public function getPipelineLength(string $pipelineId): int
    {
        $key = $this->prefix . 'pipeline:' . $pipelineId;
        return (int)Redis::llen($key);
    }

    public function clearPipeline(string $pipelineId): array
    {
        $key = $this->prefix . 'pipeline:' . $pipelineId;
        Redis::del($key);

        return [
            'success' => true,
            'pipeline_id' => $pipelineId,
        ];
    }

    public function storeSession(string $sessionId, array $sessionData, int $ttl = null): array
    {
        $key = $this->prefix . 'session:' . $sessionId;
        Cache::store('redis')->put($key, $sessionData, $ttl ?? ($this->defaultTtl * 24));

        return [
            'success' => true,
            'session_id' => $sessionId,
            'ttl' => $ttl ?? ($this->defaultTtl * 24),
        ];
    }

    public function getSession(string $sessionId): ?array
    {
        $key = $this->prefix . 'session:' . $sessionId;
        return Cache::store('redis')->get($key);
    }

    public function delete(string $key): array
    {
        $fullKey = $this->prefix . $key;
        Cache::store('redis')->forget($fullKey);
        Redis::del($fullKey);

        return [
            'success' => true,
            'key' => $key,
        ];
    }

    public function clearAll(): array
    {
        $pattern = $this->prefix . '*';
        $keys = Redis::keys($pattern);

        if (!empty($keys)) {
            Redis::del($keys);
        }

        return [
            'success' => true,
            'cleared_count' => count($keys),
        ];
    }

    public function getStats(): array
    {
        $taskKeys = Redis::keys($this->prefix . 'task:*');
        $contextKeys = Redis::keys($this->prefix . 'context:*');
        $runtimeKeys = Redis::keys($this->prefix . 'runtime:*');
        $pipelineKeys = Redis::keys($this->prefix . 'pipeline:*');
        $sessionKeys = Redis::keys($this->prefix . 'session:*');

        return [
            'tasks' => count($taskKeys),
            'contexts' => count($contextKeys),
            'runtimes' => count($runtimeKeys),
            'pipelines' => count($pipelineKeys),
            'sessions' => count($sessionKeys),
        ];
    }
}

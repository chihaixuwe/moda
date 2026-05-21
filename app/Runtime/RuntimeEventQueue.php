<?php

namespace App\Runtime;

use Illuminate\Support\Facades\Cache;

/**
 * RuntimeEventQueue - 统一的 Runtime 事件队列
 *
 * 用于 SSE 事件流推送
 */
class RuntimeEventQueue
{
    protected string $channel;

    public function __construct(string $channel = 'runtime_events')
    {
        $this->channel = $channel;
    }

    public function push(array $event): void
    {
        $queue = Cache::get($this->channel, []);
        $queue[] = array_merge($event, ['timestamp' => now()->toIso8601String()]);

        $queue = array_slice($queue, -100);
        Cache::put($this->channel, $queue, 300);
    }

    public function pull(string $conversationId, int $lastId = 0): array
    {
        $queue = Cache::get($this->channel, []);

        if ($lastId === 0) {
            return $queue;
        }

        return array_slice($queue, $lastId);
    }

    public function clear(): void
    {
        Cache::forget($this->channel);
    }
}

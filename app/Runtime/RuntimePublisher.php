<?php

namespace App\Runtime;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;

/**
 * RuntimePublisher - 统一的 Runtime 事件发布器
 *
 * 发布事件到系统：
 * 1. 日志记录
 * 2. 事件队列 (用于 SSE)
 * 3. Laravel 事件广播
 */
class RuntimePublisher
{
    protected RuntimeEventQueue $queue;

    public function __construct(RuntimeEventQueue $queue)
    {
        $this->queue = $queue;
    }

    public function publish(array $payload): void
    {
        Log::info('[Runtime] publish', $payload);

        $this->queue->push($payload);

        try {
            if (class_exists(\App\Runtime\Events\RuntimeStreamEvent::class)) {
                Event::dispatch(new \App\Runtime\Events\RuntimeStreamEvent($payload));
            }
        } catch (\Throwable $e) {
            Log::warning('RuntimePublisher dispatch failed: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\AI\OpenClaw\Contracts;

interface OpenClawAgentInterface
{
    /**
     * 执行任务并返回结果数组
     */
    public function runTask(array $params): array;

    /**
     * 订阅事件
     */
    public function subscribeEvent(string $event, callable $callback): void;
}

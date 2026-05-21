<?php
namespace App\AI\EventBus;

class RuntimeEventDispatcher
{
    const STREAM_RUNTIME = 'ai_runtime_events';
    const STREAM_AGENT = 'ai_agent_events';
    const STREAM_WORKFLOW = 'ai_workflow_events';
    const STREAM_METRICS = 'ai_metrics_events';

    /**
     * Generic dispatcher — single entrypoint for all runtime events.
     * Ensures append-only writes to the appropriate Redis stream.
     * @param string $stream one of STREAM_* constants
     * @param string $type event type (node_update | agent_update | metrics_update | workflow_update | replay_event)
     * @param array $payload arbitrary payload
     */
    public static function dispatch(string $stream, string $type, array $payload = [])
    {
        $message = array_merge(['type' => $type], ['payload' => $payload]);
        return RedisStreamPublisher::publish($stream, $message);
    }

    // convenience wrappers
    public static function dispatchRuntimeEvent(array $evt)
    {
        return self::dispatch(self::STREAM_RUNTIME, $evt['type'] ?? 'runtime', $evt['payload'] ?? $evt);
    }

    public static function dispatchAgentEvent(array $evt)
    {
        return self::dispatch(self::STREAM_AGENT, $evt['type'] ?? 'agent_update', $evt['payload'] ?? $evt);
    }
}

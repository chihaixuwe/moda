<?php
namespace App\AI\Replay;

class ReplayFrame
{
    public string $event_id;
    public string $stream;
    public int $timestamp;
    public string $type;
    public ?string $workflow_id;
    public ?string $node_id;
    public array $payload;

    public function __construct(string $eventId, string $stream, int $timestamp, string $type, ?string $workflowId, ?string $nodeId, array $payload)
    {
        $this->event_id = $eventId;
        $this->stream = $stream;
        $this->timestamp = $timestamp;
        $this->type = $type;
        $this->workflow_id = $workflowId;
        $this->node_id = $nodeId;
        $this->payload = $payload;
    }

    public static function fromRedisEntry(array $entry)
    {
        // entry: ['stream'=>..., 'id'=>..., 'fields'=>[k=>v,...]]
        $stream = $entry['stream'] ?? '';
        $id = $entry['id'] ?? '';
        $fields = $entry['fields'] ?? [];
        $type = $fields['type'] ?? ($stream === 'ai_agent_events' ? 'agent_update' : 'runtime');
        $payload = [];
        if (isset($fields['payload'])) {
            $payload = is_string($fields['payload']) ? json_decode($fields['payload'], true) ?? [] : $fields['payload'];
        } else {
            // copy all fields except type
            foreach ($fields as $k => $v) {
                if ($k === 'type') continue;
                $payload[$k] = is_string($v) ? (json_decode($v, true) ?? $v) : $v;
            }
        }

        // derive timestamp from redis id (ms-seq)
        $ts = 0;
        if (strpos($id, '-') !== false) {
            [$ms,] = explode('-', $id, 2);
            $ts = (int)$ms;
        }

        $workflow_id = $payload['workflow_id'] ?? $payload['workflowId'] ?? null;
        $node_id = $payload['node_id'] ?? $payload['nodeId'] ?? $payload['id'] ?? null;

        return new self($id, $stream, $ts, $type, $workflow_id, $node_id, $payload);
    }

    public function toArray()
    {
        return [
            'event_id' => $this->event_id,
            'stream' => $this->stream,
            'timestamp' => $this->timestamp,
            'type' => $this->type,
            'workflow_id' => $this->workflow_id,
            'node_id' => $this->node_id,
            'payload' => $this->payload,
        ];
    }
}

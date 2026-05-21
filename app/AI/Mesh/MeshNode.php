<?php

namespace App\AI\Mesh;

class MeshNode
{
    protected string $nodeId;
    protected string $name;
    protected array $capabilities;
    protected ?object $agent;
    protected array $metadata;

    public function __construct(string $nodeId, string $name, array $capabilities = [], ?object $agent = null, array $metadata = [])
    {
        $this->nodeId = $nodeId;
        $this->name = $name;
        $this->capabilities = $capabilities;
        $this->agent = $agent;
        $this->metadata = $metadata;
    }

    public function getNodeId(): string
    {
        return $this->nodeId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    public function canHandle(string $taskType): bool
    {
        return in_array($taskType, $this->capabilities, true);
    }

    public function receiveMessage(MeshMessage $message): array
    {
        if ($this->agent !== null && method_exists($this->agent, 'receiveMessage')) {
            $this->agent->receiveMessage($message);

            return [
                'node_id' => $this->nodeId,
                'name' => $this->name,
                'status' => 'delivered',
                'message' => $message->toArray(),
            ];
        }

        return [
            'node_id' => $this->nodeId,
            'name' => $this->name,
            'status' => 'queued',
            'message' => $message->toArray(),
        ];
    }

    public function toArray(): array
    {
        return [
            'node_id' => $this->nodeId,
            'name' => $this->name,
            'capabilities' => $this->capabilities,
            'metadata' => $this->metadata,
            'has_agent' => $this->agent !== null,
        ];
    }
}

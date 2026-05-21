<?php

namespace App\AI\Mesh;

class AgentMesh
{
    protected array $nodes = [];
    protected ?MeshRouter $router;

    public function __construct(?MeshRouter $router = null)
    {
        $this->router = $router;
    }

    public function registerNode(MeshNode $node): self
    {
        $this->nodes[$node->getNodeId()] = $node;

        return $this;
    }

    public function getNode(string $nodeId): ?MeshNode
    {
        return $this->nodes[$nodeId] ?? null;
    }

    public function listNodes(): array
    {
        return array_values($this->nodes);
    }

    public function findNodesByCapability(string $taskType): array
    {
        return array_filter($this->nodes, fn(MeshNode $node) => $node->canHandle($taskType));
    }

    public function routeMessage(MeshMessage $message, array $context = []): array
    {
        $destinationNodes = [];

        if ($message->getTo() === '*') {
            $destinationNodes = $this->listNodes();
        } elseif ($this->router !== null) {
            $destinationNodes = $this->router->resolveRoute($this->listNodes(), $message, $context);
        } else {
            $node = $this->getNode($message->getTo());
            if ($node !== null) {
                $destinationNodes = [$node];
            }
        }

        $results = [];

        foreach ($destinationNodes as $node) {
            $results[] = $node->receiveMessage($message);
        }

        return $results;
    }

    public function broadcastMessage(string $from, string $taskType, array $payload = [], array $metadata = []): array
    {
        $message = MeshMessage::broadcast($from, $taskType, $payload, $metadata);
        return $this->routeMessage($message, ['broadcast' => true]);
    }
}

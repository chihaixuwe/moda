<?php

namespace App\AI\Workflow;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WorkflowEngine
{
    protected string $id;
    protected string $name;
    protected array $nodes = [];
    protected array $edges = [];
    protected ?string $startNodeId;
    protected array $endNodeIds = [];
    
    public function __construct(string $name, ?string $id = null)
    {
        $this->id = $id ?? uniqid('workflow_', true);
        $this->name = $name;
        
        Log::info('[WorkflowEngine] Workflow created', [
            'workflow_id' => $this->id,
            'name' => $this->name,
        ]);
    }
    
    public function getId(): string
    {
        return $this->id;
    }
    
    public function getName(): string
    {
        return $this->name;
    }
    
    public function addNode(WorkflowNode $node): self
    {
        $this->nodes[$node->getId()] = $node;
        
        if ($this->startNodeId === null) {
            $this->startNodeId = $node->getId();
        }
        
        Log::debug('[WorkflowEngine] Node added', [
            'workflow_id' => $this->id,
            'node_id' => $node->getId(),
        ]);
        
        return $this;
    }
    
    public function addNodes(array $nodes): self
    {
        foreach ($nodes as $node) {
            $this->addNode($node);
        }
        return $this;
    }
    
    public function addEdge(WorkflowEdge $edge): self
    {
        if (!isset($this->edges[$edge->getFromNodeId()])) {
            $this->edges[$edge->getFromNodeId()] = [];
        }
        
        $this->edges[$edge->getFromNodeId()][] = $edge;
        
        usort($this->edges[$edge->getFromNodeId()], function ($a, $b) {
            return $b->getPriority() <=> $a->getPriority();
        });
        
        Log::debug('[WorkflowEngine] Edge added', [
            'workflow_id' => $this->id,
            'from' => $edge->getFromNodeId(),
            'to' => $edge->getToNodeId(),
        ]);
        
        return $this;
    }
    
    public function addEdges(array $edges): self
    {
        foreach ($edges as $edge) {
            $this->addEdge($edge);
        }
        return $this;
    }
    
    public function setStartNode(string $nodeId): self
    {
        if (!isset($this->nodes[$nodeId])) {
            throw new \InvalidArgumentException("Node {$nodeId} not found in workflow");
        }
        
        $this->startNodeId = $nodeId;
        
        Log::debug('[WorkflowEngine] Start node set', [
            'workflow_id' => $this->id,
            'node_id' => $nodeId,
        ]);
        
        return $this;
    }
    
    public function addEndNode(string $nodeId): self
    {
        if (!isset($this->nodes[$nodeId])) {
            throw new \InvalidArgumentException("Node {$nodeId} not found in workflow");
        }
        
        if (!in_array($nodeId, $this->endNodeIds)) {
            $this->endNodeIds[] = $nodeId;
        }
        
        Log::debug('[WorkflowEngine] End node added', [
            'workflow_id' => $this->id,
            'node_id' => $nodeId,
        ]);
        
        return $this;
    }
    
    public function getNode(string $nodeId): ?WorkflowNode
    {
        return $this->nodes[$nodeId] ?? null;
    }
    
    public function getNodes(): array
    {
        return $this->nodes;
    }
    
    public function getEdges(string $fromNodeId = null): array
    {
        if ($fromNodeId === null) {
            $allEdges = [];
            foreach ($this->edges as $nodeEdges) {
                $allEdges = array_merge($allEdges, $nodeEdges);
            }
            return $allEdges;
        }
        
        return $this->edges[$fromNodeId] ?? [];
    }
    
    public function getStartNodeId(): ?string
    {
        return $this->startNodeId;
    }
    
    public function getEndNodeIds(): array
    {
        return $this->endNodeIds;
    }
    
    public function isEndNode(string $nodeId): bool
    {
        return in_array($nodeId, $this->endNodeIds) ||
            empty($this->getEdges($nodeId));
    }
    
    public function getNextNodes(string $currentNodeId, WorkflowState $state, array $nodeResult): array
    {
        $edges = $this->getEdges($currentNodeId);
        $nextNodes = [];
        
        foreach ($edges as $edge) {
            if ($edge->shouldFollow($state, $nodeResult)) {
                $nextNodes[] = $edge->getToNodeId();
            }
        }
        
        return array_unique($nextNodes);
    }
    
    public function validate(): array
    {
        $errors = [];
        
        if ($this->startNodeId === null) {
            $errors[] = 'No start node defined';
        }
        
        if (empty($this->endNodeIds)) {
            $errors[] = 'No end nodes defined';
        }
        
        foreach ($this->edges as $fromNodeId => $nodeEdges) {
            if (!isset($this->nodes[$fromNodeId])) {
                $errors[] = "Edge from non-existent node: {$fromNodeId}";
            }
            
            foreach ($nodeEdges as $edge) {
                if (!isset($this->nodes[$edge->getToNodeId()])) {
                    $errors[] = "Edge to non-existent node: {$edge->getToNodeId()}";
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
    
    public function createState(array $initialContext = [], int $maxRetries = 3): WorkflowState
    {
        return WorkflowState::make($this->id, $initialContext, $maxRetries);
    }
    
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'nodes' => array_map(fn($node) => $node->toArray(), $this->nodes),
            'edges' => array_map(fn($edge) => $edge->toArray(), $this->getEdges()),
            'start_node_id' => $this->startNodeId,
            'end_node_ids' => $this->endNodeIds,
        ];
    }
    
    public static function make(string $name, ?string $id = null): self
    {
        return new self($name, $id);
    }
}

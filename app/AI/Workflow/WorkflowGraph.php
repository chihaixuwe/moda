<?php

namespace App\AI\Workflow;

class WorkflowGraph
{
    protected WorkflowEngine $workflow;

    public function __construct(WorkflowEngine $workflow)
    {
        $this->workflow = $workflow;
    }

    public function addNode(WorkflowNode $node): self
    {
        $this->workflow->addNode($node);
        return $this;
    }

    public function addEdge(WorkflowEdge $edge): self
    {
        $this->workflow->addEdge($edge);
        return $this;
    }

    public function getWorkflow(): WorkflowEngine
    {
        return $this->workflow;
    }

    public function toArray(): array
    {
        return [
            'workflow' => $this->workflow->toArray(),
            'nodes' => array_values(array_map(fn($node) => $node->toArray(), $this->workflow->getNodes())),
            'edges' => array_map(fn($edge) => $edge->toArray(), $this->workflow->getEdges()),
        ];
    }

    public function compile(array $graphDefinition): WorkflowEngine
    {
        $this->workflow = WorkflowEngine::make($graphDefinition['name'] ?? 'compiled_workflow');

        foreach ($graphDefinition['nodes'] ?? [] as $nodeData) {
            $node = WorkflowNode::make(
                $nodeData['id'],
                $nodeData['name'],
                $nodeData['type'] ?? WorkflowNode::TYPE_ACTION,
                $nodeData['handler'] ?? null,
                $nodeData['config'] ?? [],
                $nodeData['timeout'] ?? 300,
                $nodeData['max_retries'] ?? 3
            );
            $this->workflow->addNode($node);
        }

        foreach ($graphDefinition['edges'] ?? [] as $edgeData) {
            $edge = WorkflowEdge::make(
                $edgeData['from'],
                $edgeData['to'],
                $edgeData['priority'] ?? 0,
                $edgeData['condition'] ?? null
            );
            $this->workflow->addEdge($edge);
        }

        if (!empty($graphDefinition['start_node'])) {
            $this->workflow->setStartNode($graphDefinition['start_node']);
        }

        foreach ($graphDefinition['end_nodes'] ?? [] as $endNodeId) {
            $this->workflow->addEndNode($endNodeId);
        }

        return $this->workflow;
    }
}

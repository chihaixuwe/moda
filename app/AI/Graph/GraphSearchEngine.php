<?php

namespace App\AI\Graph;

class GraphSearchEngine
{
    protected KnowledgeGraphEngine $knowledgeGraph;

    public function __construct(KnowledgeGraphEngine $knowledgeGraph)
    {
        $this->knowledgeGraph = $knowledgeGraph;
    }

    public function searchEntities(string $type, array $filters = []): array
    {
        return $this->knowledgeGraph->searchByLabel($type, $filters);
    }

    public function findRelated(string $type, string $id, int $depth = 2): array
    {
        return $this->knowledgeGraph->fetchNeighbors($type, $id, $depth);
    }
}

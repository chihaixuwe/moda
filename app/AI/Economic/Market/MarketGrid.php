<?php

namespace App\AI\Economic\Market;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MarketGrid
{
    protected string $gridId;
    protected array $nodes;
    protected array $edges;
    protected array $nodeIndex;
    protected array $adjacencyList;
    protected array $config;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->gridId = uniqid('market_grid_', true);
        $this->nodes = [];
        $this->edges = [];
        $this->nodeIndex = [];
        $this->adjacencyList = [];
        $this->config = array_merge([
            'max_nodes' => 1000,
            'max_edges' => 10000,
        ], $config);
        $this->metadata = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGridId(): string
    {
        return $this->gridId;
    }

    public function addNode(MarketNode $node): self
    {
        $nodeId = $node->getNodeId();
        
        if (isset($this->nodes[$nodeId])) {
            Log::warning("[MarketGrid] Node already exists", ['node_id' => $nodeId]);
            return $this;
        }

        if (count($this->nodes) >= $this->config['max_nodes']) {
            Log::warning("[MarketGrid] Max nodes reached", ['max' => $this->config['max_nodes']]);
            return $this;
        }

        $this->nodes[$nodeId] = $node;
        $this->nodeIndex[$nodeId] = $node;
        $this->adjacencyList[$nodeId] = [];
        $this->updatedAt = Carbon::now();

        Log::info("[MarketGrid] Node added", [
            'node_id' => $nodeId,
            'type' => $node->getType(),
            'name' => $node->getName(),
        ]);

        return $this;
    }

    public function addEdge(MarketEdge $edge): self
    {
        $edgeId = $edge->getEdgeId();
        $fromNodeId = $edge->getFromNodeId();
        $toNodeId = $edge->getToNodeId();

        if (!isset($this->nodes[$fromNodeId]) || !isset($this->nodes[$toNodeId])) {
            Log::warning("[MarketGrid] Cannot add edge - node not found", [
                'from' => $fromNodeId,
                'to' => $toNodeId,
            ]);
            return $this;
        }

        if (isset($this->edges[$edgeId])) {
            Log::warning("[MarketGrid] Edge already exists", ['edge_id' => $edgeId]);
            return $this;
        }

        if (count($this->edges) >= $this->config['max_edges']) {
            Log::warning("[MarketGrid] Max edges reached", ['max' => $this->config['max_edges']]);
            return $this;
        }

        $this->edges[$edgeId] = $edge;
        $this->adjacencyList[$fromNodeId][] = $edgeId;
        $this->adjacencyList[$toNodeId][] = $edgeId;
        $this->updatedAt = Carbon::now();

        Log::info("[MarketGrid] Edge added", [
            'edge_id' => $edgeId,
            'from' => $fromNodeId,
            'to' => $toNodeId,
            'type' => $edge->getType(),
        ]);

        return $this;
    }

    public function getNode(string $nodeId): ?MarketNode
    {
        return $this->nodes[$nodeId] ?? null;
    }

    public function getEdge(string $edgeId): ?MarketEdge
    {
        return $this->edges[$edgeId] ?? null;
    }

    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getEdges(): array
    {
        return $this->edges;
    }

    public function getNodesByType(string $type): array
    {
        return array_filter($this->nodes, function (MarketNode $node) use ($type) {
            return $node->getType() === $type;
        });
    }

    public function getEdgesByType(string $type): array
    {
        return array_filter($this->edges, function (MarketEdge $edge) use ($type) {
            return $edge->getType() === $type;
        });
    }

    public function getConnectedEdges(string $nodeId): array
    {
        if (!isset($this->adjacencyList[$nodeId])) {
            return [];
        }

        $edges = [];
        foreach ($this->adjacencyList[$nodeId] as $edgeId) {
            if (isset($this->edges[$edgeId])) {
                $edges[$edgeId] = $this->edges[$edgeId];
            }
        }

        return $edges;
    }

    public function findShortageNodes(): array
    {
        $shortageNodes = [];

        foreach ($this->nodes as $nodeId => $node) {
            $inventory = $node->getStateValue('inventory', 0);
            $reorderPoint = $node->getStateValue('reorder_point', 100);

            if ($inventory < $reorderPoint) {
                $shortageNodes[] = [
                    'node_id' => $nodeId,
                    'node' => $node,
                    'inventory' => $inventory,
                    'reorder_point' => $reorderPoint,
                    'shortage' => $reorderPoint - $inventory,
                ];
            }
        }

        usort($shortageNodes, function ($a, $b) {
            return $b['shortage'] <=> $a['shortage'];
        });

        return $shortageNodes;
    }

    public function findSupplyChainBreaks(): array
    {
        $breaks = [];

        foreach ($this->edges as $edgeId => $edge) {
            if ($edge->isDependency()) {
                $strength = $edge->getStrength();
                $fromNode = $this->getNode($edge->getFromNodeId());
                $toNode = $this->getNode($edge->getToNodeId());

                if ($fromNode && $toNode) {
                    $fromHealth = $fromNode->getHealthScore();
                    $toHealth = $toNode->getHealthScore();

                    if ($strength > 0.7 && ($fromHealth < 50 || $toHealth < 50)) {
                        $breaks[] = [
                            'edge_id' => $edgeId,
                            'edge' => $edge,
                            'from_node' => $fromNode,
                            'to_node' => $toNode,
                            'risk_level' => 'high',
                        ];
                    }
                }
            }
        }

        return $breaks;
    }

    public function findPriceFluctuations(float $threshold = 0.1): array
    {
        $fluctuations = [];

        foreach ($this->edges as $edgeId => $edge) {
            if ($edge->isTrade()) {
                $price = $edge->getPrice();
                $risk = $edge->getRisk();

                if ($risk > $threshold) {
                    $fluctuations[] = [
                        'edge_id' => $edgeId,
                        'edge' => $edge,
                        'price' => $price,
                        'risk' => $risk,
                    ];
                }
            }
        }

        usort($fluctuations, function ($a, $b) {
            return $b['risk'] <=> $a['risk'];
        });

        return $fluctuations;
    }

    public function findRiskAmplifyingNodes(float $threshold = 0.7): array
    {
        $riskNodes = [];

        foreach ($this->nodes as $nodeId => $node) {
            $connectedEdges = $this->getConnectedEdges($nodeId);
            $highRiskEdges = array_filter($connectedEdges, function (MarketEdge $edge) use ($threshold) {
                return $edge->getRisk() > $threshold;
            });

            if (count($highRiskEdges) >= 3) {
                $riskNodes[] = [
                    'node_id' => $nodeId,
                    'node' => $node,
                    'high_risk_edges' => count($highRiskEdges),
                    'total_edges' => count($connectedEdges),
                ];
            }
        }

        return $riskNodes;
    }

    public function getNodeCount(): int
    {
        return count($this->nodes);
    }

    public function getEdgeCount(): int
    {
        return count($this->edges);
    }

    public function toArray(): array
    {
        return [
            'grid_id' => $this->gridId,
            'node_count' => $this->getNodeCount(),
            'edge_count' => $this->getEdgeCount(),
            'nodes' => array_map(function (MarketNode $node) {
                return $node->toArray();
            }, $this->nodes),
            'edges' => array_map(function (MarketEdge $edge) {
                return $edge->toArray();
            }, $this->edges),
            'config' => $this->config,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Market Grid】\n";
        $text .= "Grid ID: {$this->gridId}\n";
        $text .= "Nodes: {$this->getNodeCount()}\n";
        $text .= "Edges: {$this->getEdgeCount()}\n";

        $companies = count($this->getNodesByType(MarketNode::TYPE_COMPANY));
        $suppliers = count($this->getNodesByType(MarketNode::TYPE_SUPPLIER));
        $consumers = count($this->getNodesByType(MarketNode::TYPE_CONSUMER));
        $text .= "Companies: {$companies} | Suppliers: {$suppliers} | Consumers: {$consumers}\n";

        $shortages = $this->findShortageNodes();
        if (count($shortages) > 0) {
            $text .= "\n⚠️ Shortage Nodes: " . count($shortages) . "\n";
        }

        $breaks = $this->findSupplyChainBreaks();
        if (count($breaks) > 0) {
            $text .= "🚨 Supply Chain Breaks: " . count($breaks) . "\n";
        }

        return $text;
    }
}

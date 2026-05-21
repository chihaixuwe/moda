<?php

namespace App\AI\Civilization\Society;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InfluenceGraph
{
    protected string $graphId;
    protected array $config;
    protected array $nodes;
    protected array $edges;
    protected array $influenceScores;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const EDGE_TYPE_INFLUENCE = 'influence';
    public const EDGE_TYPE_CONTROL = 'control';
    public const EDGE_TYPE_TRUST = 'trust';
    public const EDGE_TYPE_COLLABORATION = 'collaboration';

    public function __construct(array $config = [])
    {
        $this->graphId = uniqid('influence_graph_', true);
        $this->config = array_merge([
            'edge_decay_rate' => 0.005,
            'influence_decay' => 0.01,
            'centrality_update_interval' => 3600,
        ], $config);
        $this->nodes = [];
        $this->edges = [];
        $this->influenceScores = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGraphId(): string
    {
        return $this->graphId;
    }

    public function addNode(string $nodeId, array $nodeData = []): array
    {
        Log::info("[InfluenceGraph] Adding node", [
            'graph_id' => $this->graphId,
            'node_id' => $nodeId,
        ]);

        $this->nodes[$nodeId] = array_merge([
            'node_id' => $nodeId,
            'added_at' => Carbon::now()->toDateTimeString(),
            'type' => 'agent',
            'influence' => 0.5,
            'centrality' => 0.5,
        ], $nodeData);

        $this->influenceScores[$nodeId] = 0.5;
        $this->updatedAt = Carbon::now();

        return $this->nodes[$nodeId];
    }

    public function addEdge(string $fromId, string $toId, string $type = self::EDGE_TYPE_INFLUENCE, float $weight = 0.5): array
    {
        Log::info("[InfluenceGraph] Adding edge", [
            'graph_id' => $this->graphId,
            'from' => $fromId,
            'to' => $toId,
            'type' => $type,
        ]);

        $edgeId = "{$fromId}_{$toId}_{$type}";

        $this->edges[$edgeId] = [
            'edge_id' => $edgeId,
            'from' => $fromId,
            'to' => $toId,
            'type' => $type,
            'weight' => max(0.0, min(1.0, $weight)),
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->updateInfluenceScores();
        $this->updatedAt = Carbon::now();

        return $this->edges[$edgeId];
    }

    public function updateEdgeWeight(string $fromId, string $toId, string $type, float $delta): array
    {
        $edgeId = "{$fromId}_{$toId}_{$type}";

        if (!isset($this->edges[$edgeId])) {
            return $this->addEdge($fromId, $toId, $type, 0.5 + $delta);
        }

        $oldWeight = $this->edges[$edgeId]['weight'];
        $newWeight = max(0.0, min(1.0, $oldWeight + $delta));
        $this->edges[$edgeId]['weight'] = $newWeight;

        $this->updateInfluenceScores();
        $this->updatedAt = Carbon::now();

        return [
            'edge_id' => $edgeId,
            'old_weight' => $oldWeight,
            'new_weight' => $newWeight,
            'delta' => $delta,
        ];
    }

    protected function updateInfluenceScores(): void
    {
        foreach ($this->nodes as $nodeId => $node) {
            $incomingInfluence = 0;
            $outgoingInfluence = 0;
            $incomingCount = 0;
            $outgoingCount = 0;

            foreach ($this->edges as $edge) {
                if ($edge['to'] === $nodeId) {
                    $incomingInfluence += $edge['weight'];
                    $incomingCount++;
                }
                if ($edge['from'] === $nodeId) {
                    $outgoingInfluence += $edge['weight'];
                    $outgoingCount++;
                }
            }

            $inAvg = $incomingCount > 0 ? $incomingInfluence / $incomingCount : 0;
            $outAvg = $outgoingCount > 0 ? $outgoingInfluence / $outgoingCount : 0;

            $this->influenceScores[$nodeId] = ($inAvg * 0.4) + ($outAvg * 0.6);
            $this->nodes[$nodeId]['influence'] = $this->influenceScores[$nodeId];
            $this->nodes[$nodeId]['centrality'] = $this->calculateCentrality($nodeId);
        }
    }

    protected function calculateCentrality(string $nodeId): float
    {
        $connectedCount = 0;

        foreach ($this->edges as $edge) {
            if ($edge['from'] === $nodeId || $edge['to'] === $nodeId) {
                $connectedCount++;
            }
        }

        $maxPossible = count($this->nodes) - 1;
        return $maxPossible > 0 ? $connectedCount / ($maxPossible * 2) : 0;
    }

    public function getInfluenceScore(string $nodeId): float
    {
        return $this->influenceScores[$nodeId] ?? 0;
    }

    public function getMostInfluential(int $limit = 10): array
    {
        arsort($this->influenceScores);
        $topNodes = [];
        $count = 0;

        foreach ($this->influenceScores as $nodeId => $score) {
            if ($count >= $limit) break;
            if (isset($this->nodes[$nodeId])) {
                $topNodes[] = array_merge($this->nodes[$nodeId], ['influence_score' => $score]);
            }
            $count++;
        }

        return $topNodes;
    }

    public function getPowerCenters(): array
    {
        $powerCenters = [];

        foreach ($this->nodes as $nodeId => $node) {
            if ($node['influence'] > 0.7 && $node['centrality'] > 0.5) {
                $powerCenters[] = $node;
            }
        }

        usort($powerCenters, fn($a, $b) => $b['influence'] <=> $a['influence']);

        return $powerCenters;
    }

    public function getResourceControllers(): array
    {
        $controllers = [];

        foreach ($this->edges as $edge) {
            if ($edge['type'] === self::EDGE_TYPE_CONTROL && $edge['weight'] > 0.6) {
                if (!isset($controllers[$edge['from']])) {
                    $controllers[$edge['from']] = [];
                }
                $controllers[$edge['from']][] = $edge['to'];
            }
        }

        uasort($controllers, fn($a, $b) => count($b) <=> count($a));

        return $controllers;
    }

    public function getDecisionInfluencers(): array
    {
        $influencers = [];

        foreach ($this->edges as $edge) {
            if ($edge['type'] === self::EDGE_TYPE_INFLUENCE && $edge['weight'] > 0.5) {
                if (!isset($influencers[$edge['from']])) {
                    $influencers[$edge['from']] = ['count' => 0, 'total_weight' => 0];
                }
                $influencers[$edge['from']]['count']++;
                $influencers[$edge['from']]['total_weight'] += $edge['weight'];
            }
        }

        uasort($influencers, fn($a, $b) => $b['total_weight'] <=> $a['total_weight']);

        return $influencers;
    }

    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getEdges(): array
    {
        return $this->edges;
    }

    public function toArray(): array
    {
        return [
            'graph_id' => $this->graphId,
            'config' => $this->config,
            'nodes_count' => count($this->nodes),
            'edges_count' => count($this->edges),
            'power_centers_count' => count($this->getPowerCenters()),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Influence Graph】\n";
        $text .= "Graph ID: {$this->graphId}\n";
        $text .= "Nodes: " . count($this->nodes) . "\n";
        $text .= "Edges: " . count($this->edges) . "\n";
        $text .= "Power Centers: " . count($this->getPowerCenters()) . "\n";
        $text .= "🌌 Purpose: AI power topology - who influences whom, who controls resources, who influences decisions\n";

        return $text;
    }
}

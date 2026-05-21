<?php

namespace App\AI\Routing;

use App\AI\Mesh\MeshNode;

class AgentPriorityRouter
{
    public function rankAgents(array $nodes, array $context = []): array
    {
        $scores = [];

        foreach ($nodes as $node) {
            if (!$node instanceof MeshNode) {
                continue;
            }

            $scores[$node->getNodeId()] = $this->scoreNode($node, $context);
        }

        arsort($scores);

        return array_keys($scores);
    }

    protected function scoreNode(MeshNode $node, array $context): float
    {
        $score = 0.0;
        $capabilities = $node->getCapabilities();

        if (!empty($context['trend_priority']) && in_array('trend_analysis', $capabilities, true)) {
            $score += 0.5;
        }

        if (!empty($context['fashion_priority']) && in_array('fashion_recommendation', $capabilities, true)) {
            $score += 0.5;
        }

        if (!empty($context['inventory_pressure']) && in_array('supply_planning', $capabilities, true)) {
            $score += 0.4;
        }

        return $score + count($capabilities) * 0.03;
    }
}

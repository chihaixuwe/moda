<?php

namespace App\AI\Mesh;

class MeshRouter
{
    public function resolveRoute(array $nodes, MeshMessage $message, array $context = []): array
    {
        if ($message->getTo() === '*') {
            return $nodes;
        }

        $taskType = $message->getTaskType();
        $selected = array_filter($nodes, fn(MeshNode $node) => $node->canHandle($taskType));

        if (!empty($selected)) {
            return $this->prioritizeNodes($selected, $context);
        }

        return $nodes;
    }

    protected function prioritizeNodes(array $nodes, array $context = []): array
    {
        uasort($nodes, function (MeshNode $a, MeshNode $b) use ($context) {
            $weightA = $this->scoreNode($a, $context);
            $weightB = $this->scoreNode($b, $context);
            return $weightB <=> $weightA;
        });

        return array_values($nodes);
    }

    protected function scoreNode(MeshNode $node, array $context): float
    {
        $score = 0.0;
        $capabilities = $node->getCapabilities();

        if (!empty($context['trend_priority']) && in_array('trend_analysis', $capabilities, true)) {
            $score += 0.4;
        }

        if (!empty($context['styling_priority']) && in_array('fashion_recommendation', $capabilities, true)) {
            $score += 0.4;
        }

        $score += count($capabilities) * 0.05;

        return $score;
    }
}

<?php

namespace App\AI\Fusion;

class HybridSearchEngine
{
    public function search(array $graphCandidates, array $vectorCandidates): array
    {
        $merged = [];
        $scores = [];

        foreach ($graphCandidates as $candidate) {
            $id = $candidate['item']['row'][0]['n']['properties']['id'] ?? uniqid('graph_');
            $scores[$id] = ($scores[$id] ?? 0) + 1.0;
            $merged[$id] = ['id' => $id, 'source' => 'graph', 'item' => $candidate];
        }

        foreach ($vectorCandidates as $candidate) {
            $id = $candidate['id'] ?? uniqid('vector_');
            $scores[$id] = ($scores[$id] ?? 0) + ($candidate['score'] ?? 0.5);
            $merged[$id] = ['id' => $id, 'source' => 'vector', 'item' => $candidate];
        }

        uasort($merged, fn($a, $b) => ($scores[$b['id']] ?? 0) <=> ($scores[$a['id']] ?? 0));

        return array_values($merged);
    }
}

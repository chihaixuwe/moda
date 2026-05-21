<?php

namespace App\AI\Routing;

class MemoryRouteResolver
{
    public function resolve(array $memoryRequest): array
    {
        $route = [];

        if (!empty($memoryRequest['scope'])) {
            $route['scope'] = $memoryRequest['scope'];
        } elseif (!empty($memoryRequest['temporal_focus'])) {
            $route['scope'] = $memoryRequest['temporal_focus'] === 'long_term' ? 'long_term' : 'working_memory';
        } else {
            $route['scope'] = 'semantic';
        }

        $route['storage'] = match ($route['scope']) {
            'long_term' => 'vector_store',
            'semantic' => 'knowledge_graph',
            'working_memory' => 'temporal_cache',
            default => 'knowledge_graph',
        };

        $route['priority'] = $memoryRequest['priority'] ?? 'balanced';
        $route['query_profile'] = $memoryRequest['query_profile'] ?? 'contextual';

        return $route;
    }

    public function buildRequest(array $context = []): array
    {
        return [
            'scope' => $context['memory_scope'] ?? 'semantic',
            'priority' => $context['memory_priority'] ?? 'balanced',
            'query_profile' => $context['query_profile'] ?? 'contextual',
        ];
    }
}

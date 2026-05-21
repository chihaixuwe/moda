<?php

namespace App\AI\Graph;

use Illuminate\Support\Facades\Log;

class GraphMemoryEngine
{
    protected KnowledgeGraphEngine $knowledgeGraph;
    protected EntityRelationMapper $mapper;

    public function __construct(KnowledgeGraphEngine $knowledgeGraph, EntityRelationMapper $mapper)
    {
        $this->knowledgeGraph = $knowledgeGraph;
        $this->mapper = $mapper;
    }

    public function ingestEvent(string $userId, string $eventType, array $context = []): array
    {
        $this->knowledgeGraph->createEntity('user', $userId, ['source' => 'behavior_memory']);

        if (!empty($context['style_id'])) {
            $this->knowledgeGraph->createEntity('style', $context['style_id'], ['name' => $context['style_name'] ?? 'unknown']);
            $this->knowledgeGraph->relateEntities('user', $userId, 'likes', 'style', $context['style_id'], [
                'weight' => $this->estimateWeight($eventType),
                'event' => $eventType,
                'created_at' => now()->toDateTimeString(),
            ]);
        }

        if (!empty($context['product_id'])) {
            $this->knowledgeGraph->createEntity('product', $context['product_id'], ['title' => $context['product_title'] ?? 'unknown']);
            $this->knowledgeGraph->relateEntities('user', $userId, $this->mapEventToRelation($eventType), 'product', $context['product_id'], [
                'event' => $eventType,
                'created_at' => now()->toDateTimeString(),
            ]);
        }

        Log::info('[GraphMemoryEngine] Ingested event', ['user' => $userId, 'event' => $eventType, 'context' => $context]);

        return ['status' => 'ok', 'event_type' => $eventType, 'context' => $context];
    }

    protected function mapEventToRelation(string $eventType): string
    {
        return match ($eventType) {
            'purchase', 'checkout' => 'bought',
            'view', 'click', 'hover' => 'viewed',
            'favorite', 'collect' => 'likes',
            'modify', 'customize' => 'modified',
            default => 'viewed',
        };
    }

    protected function estimateWeight(string $eventType): float
    {
        return match ($eventType) {
            'purchase', 'favorite', 'collect' => 0.9,
            'view', 'hover', 'click' => 0.4,
            'modify', 'customize' => 0.75,
            default => 0.5,
        };
    }
}

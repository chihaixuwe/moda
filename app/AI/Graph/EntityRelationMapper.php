<?php

namespace App\AI\Graph;

class EntityRelationMapper
{
    protected array $entityLabels = [
        'user' => 'User',
        'style' => 'Style',
        'brand' => 'Brand',
        'product' => 'Product',
        'sku' => 'SKU',
        'trend' => 'Trend',
        'material' => 'Material',
        'color' => 'Color',
        'agent' => 'Agent',
        'prompt' => 'Prompt',
        'workflow' => 'Workflow',
        'supplier' => 'Supplier',
        'region' => 'Region',
    ];

    protected array $relationTypes = [
        'likes' => 'LIKES',
        'bought' => 'BOUGHT',
        'similar_to' => 'SIMILAR_TO',
        'inspired_by' => 'INSPIRED_BY',
        'generated_by' => 'GENERATED_BY',
        'supplied_by' => 'SUPPLIED_BY',
        'trending_in' => 'TRENDING_IN',
        'uses_prompt' => 'USES_PROMPT',
        'created_by_agent' => 'CREATED_BY_AGENT',
        'default_style' => 'DEFAULT_STYLE',
        'viewed' => 'VIEWED',
        'modified' => 'MODIFIED',
    ];

    public function getNodeLabel(string $entityType): string
    {
        return $this->entityLabels[strtolower($entityType)] ?? ucfirst($entityType);
    }

    public function getRelationshipType(string $relationKey): string
    {
        return $this->relationTypes[strtolower($relationKey)] ?? strtoupper(str_replace(' ', '_', $relationKey));
    }

    public function buildNodePayload(string $entityType, string $entityId, array $properties = []): array
    {
        return array_merge(['id' => $entityId, 'type' => $this->getNodeLabel($entityType)], $properties);
    }

    public function buildRelationshipPayload(string $relationKey, array $properties = []): array
    {
        return array_merge(['type' => $this->getRelationshipType($relationKey)], $properties);
    }

    public function getEntityLabels(): array
    {
        return $this->entityLabels;
    }

    public function getRelationTypes(): array
    {
        return $this->relationTypes;
    }
}

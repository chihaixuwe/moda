<?php

namespace App\AI\Cognition;

class FashionContextState extends CognitiveState
{
    public function __construct(array $context = [], array $metadata = [])
    {
        parent::__construct('fashion_context', $context, $metadata);
    }

    public function updateContext(array $contextData): void
    {
        $existing = $this->getValue('context', []);
        $this->setValue('context', array_merge($existing, $contextData));
    }

    public function getContextSummary(): array
    {
        return [
            'context' => $this->getValue('context', []),
            'last_updated' => $this->getValue('last_updated_at', null),
        ];
    }

    public function markUpdated(): void
    {
        $this->setValue('last_updated_at', now()->toDateTimeString());
    }
}

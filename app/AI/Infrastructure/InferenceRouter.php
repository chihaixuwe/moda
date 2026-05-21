<?php

namespace App\AI\Infrastructure;

class InferenceRouter
{
    protected AIProviderManager $providerManager;
    protected ModelRegistry $modelRegistry;
    protected PromptRegistry $promptRegistry;

    protected array $taskModelMapping = [
        'design_generation' => [
            'primary' => 'flux-schnell',
            'fallback' => 'sdxl-turbo',
            'providers' => ['flux', 'stability'],
        ],
        'reasoning' => [
            'primary' => 'deepseek-coder',
            'fallback' => 'claude-3-5-sonnet',
            'providers' => ['deepseek', 'anthropic'],
        ],
        'embedding' => [
            'primary' => 'bge-large-zh-v1.5',
            'fallback' => 'text-embedding-3-small',
            'providers' => ['ollama', 'openai'],
        ],
        'vision' => [
            'primary' => 'qwen-vl-max',
            'fallback' => 'gpt-4o',
            'providers' => ['ollama', 'openai'],
        ],
        'text_generation' => [
            'primary' => 'llama-3.1-70b',
            'fallback' => 'gpt-4o-mini',
            'providers' => ['ollama', 'openai'],
        ],
        '3d_generation' => [
            'primary' => 'tripo-sr',
            'fallback' => 'luma-dream',
            'providers' => ['tripo', 'luma'],
        ],
    ];

    public function __construct(AIProviderManager $providerManager, ModelRegistry $modelRegistry, PromptRegistry $promptRegistry)
    {
        $this->providerManager = $providerManager;
        $this->modelRegistry = $modelRegistry;
        $this->promptRegistry = $promptRegistry;
    }

    public function route(string $taskType, array $payload = [], ?string $preferredProvider = null): array
    {
        $mapping = $this->taskModelMapping[$taskType] ?? null;

        if ($mapping === null) {
            return [
                'success' => false,
                'message' => "Unknown task type: {$taskType}",
            ];
        }

        $selectedProvider = $this->selectProviderForTask($mapping, $preferredProvider);
        $selectedModel = $this->selectModelForTask($mapping, $selectedProvider);

        if ($selectedProvider === null || $selectedModel === null) {
            return [
                'success' => false,
                'message' => 'No available providers or models for this task.',
            ];
        }

        return [
            'success' => true,
            'task_type' => $taskType,
            'provider' => $selectedProvider,
            'model' => $selectedModel,
            'payload' => $payload,
            'routing_strategy' => $this->getRoutingStrategy($taskType),
        ];
    }

    public function routeTextInference(string $promptKey, array $payload = [], ?string $providerKey = null): array
    {
        $provider = $this->selectProvider($providerKey);
        $prompt = $this->promptRegistry->getPrompt($promptKey);

        if ($provider === null || $prompt === null) {
            return [
                'success' => false,
                'message' => 'Provider or prompt not found.',
            ];
        }

        return [
            'success' => true,
            'provider' => $provider,
            'prompt' => $prompt,
            'payload' => $payload,
        ];
    }

    protected function selectProviderForTask(array $mapping, ?string $preferredProvider): ?array
    {
        if ($preferredProvider !== null) {
            $provider = $this->providerManager->getProvider($preferredProvider);
            if ($provider !== null && in_array($preferredProvider, $mapping['providers'])) {
                return $provider;
            }
        }

        foreach ($mapping['providers'] as $providerKey) {
            $provider = $this->providerManager->getProvider($providerKey);
            if ($provider !== null) {
                return $provider;
            }
        }

        return $this->providerManager->getDefaultProvider();
    }

    protected function selectModelForTask(array $mapping, ?array $provider): ?array
    {
        if ($provider === null) {
            return null;
        }

        $model = $this->modelRegistry->getModel($mapping['primary']);
        if ($model !== null) {
            return $model;
        }

        $model = $this->modelRegistry->getModel($mapping['fallback']);
        if ($model !== null) {
            return $model;
        }

        $models = $this->modelRegistry->listModels();
        foreach ($models as $name => $model) {
            if (($model['provider'] ?? null) === ($provider['name'] ?? $provider['key'] ?? null)) {
                return $model;
            }
        }

        return !empty($models) ? array_values($models)[0] : null;
    }

    protected function selectProvider(?string $providerKey): ?array
    {
        if ($providerKey !== null) {
            return $this->providerManager->getProvider($providerKey);
        }

        return $this->providerManager->getDefaultProvider();
    }

    protected function getRoutingStrategy(string $taskType): string
    {
        $strategies = [
            'design_generation' => 'quality_priority',
            'reasoning' => 'speed_priority',
            'embedding' => 'cost_priority',
            'vision' => 'accuracy_priority',
            'text_generation' => 'balanced',
            '3d_generation' => 'quality_priority',
        ];

        return $strategies[$taskType] ?? 'balanced';
    }

    public function getAvailableTasks(): array
    {
        return array_keys($this->taskModelMapping);
    }

    public function getTaskConfiguration(string $taskType): ?array
    {
        return $this->taskModelMapping[$taskType] ?? null;
    }
}

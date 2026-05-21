<?php

namespace App\AI\LLM\Ollama;

class OllamaInferenceEngine
{
    protected OllamaClient $client;
    protected OllamaModelRegistry $modelRegistry;

    public function __construct(OllamaClient $client, OllamaModelRegistry $modelRegistry)
    {
        $this->client = $client;
        $this->modelRegistry = $modelRegistry;
    }

    public function infer(string $modelName, string $prompt, array $options = []): array
    {
        $model = $this->modelRegistry->getModel($modelName);

        if ($model === null) {
            return ['success' => false, 'message' => "Model {$modelName} is not registered."];
        }

        return [
            'success' => true,
            'model' => $modelName,
            'prompt' => $prompt,
            'options' => array_merge($model, $options),
        ];
    }
}

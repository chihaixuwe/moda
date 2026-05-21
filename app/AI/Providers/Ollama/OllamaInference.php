<?php

namespace App\AI\Providers\Ollama;

use App\AI\Admin\AIConfigCenter;
use App\AI\Infrastructure\PromptRegistry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OllamaInference
{
    protected OllamaClient $client;
    protected PromptRegistry $promptRegistry;
    protected string $defaultModel;
    protected string $visionModel;
    protected string $reasoningModel;
    
    public const MODEL_DEEPSEEK_R1 = 'deepseek-r1';
    public const MODEL_QWEN3 = 'qwen3';
    public const MODEL_LLAMA3_1 = 'llama3.1';
    public const MODEL_LLAVA = 'llava';
    public const MODEL_MISTRAL = 'mistral';
    
    public function __construct(
        ?OllamaClient $client = null,
        ?PromptRegistry $promptRegistry = null,
        ?AIConfigCenter $configCenter = null
    ) {
        $this->client = $client ?? OllamaClient::make($configCenter);
        $this->promptRegistry = $promptRegistry ?? PromptRegistry::make();
        $configCenter = $configCenter ?? AIConfigCenter::make();
        $ollamaConfig = $configCenter->getProvider(AIConfigCenter::PROVIDER_OLLAMA);
        
        $this->defaultModel = $ollamaConfig['default_model'] ?? self::MODEL_LLAMA3_1;
        $this->visionModel = $ollamaConfig['vision_model'] ?? self::MODEL_LLAVA;
        $this->reasoningModel = $ollamaConfig['reasoning_model'] ?? self::MODEL_DEEPSEEK_R1;
        
        Log::info('[OllamaInference] Initialized', [
            'default_model' => $this->defaultModel,
            'vision_model' => $this->visionModel,
            'reasoning_model' => $this->reasoningModel,
        ]);
    }
    
    public function generate(
        string $prompt,
        ?string $model = null,
        array $options = [],
        bool $stream = false
    ): array {
        $model = $model ?? $this->defaultModel;
        
        Log::debug('[OllamaInference] Generating', [
            'model' => $model,
            'prompt_length' => strlen($prompt),
        ]);
        
        $result = $this->client->generate($model, $prompt, $options, $stream);
        
        if (!$result['success']) {
            Log::error('[OllamaInference] Generation failed', [
                'error' => $result['error'] ?? 'Unknown error',
            ]);
            return $result;
        }
        
        return [
            'success' => true,
            'model' => $model,
            'response' => $result['response']['response'] ?? '',
            'full_response' => $result['response'],
            'duration_ms' => $result['duration_ms'] ?? 0,
        ];
    }
    
    public function chat(
        array $messages,
        ?string $model = null,
        array $options = [],
        bool $stream = false
    ): array {
        $model = $model ?? $this->defaultModel;
        
        Log::debug('[OllamaInference] Chatting', [
            'model' => $model,
            'message_count' => count($messages),
        ]);
        
        $result = $this->client->chat($model, $messages, $options, $stream);
        
        if (!$result['success']) {
            Log::error('[OllamaInference] Chat failed', [
                'error' => $result['error'] ?? 'Unknown error',
            ]);
            return $result;
        }
        
        return [
            'success' => true,
            'model' => $model,
            'response' => $result['response']['message']['content'] ?? '',
            'full_response' => $result['response'],
            'duration_ms' => $result['duration_ms'] ?? 0,
        ];
    }
    
    public function reason(
        string $prompt,
        ?string $model = null,
        array $options = []
    ): array {
        $model = $model ?? $this->reasoningModel;
        
        Log::info('[OllamaInference] Reasoning', [
            'model' => $model,
        ]);
        
        return $this->generate($prompt, $model, $options);
    }
    
    public function vision(
        string $prompt,
        array $images,
        ?string $model = null,
        array $options = []
    ): array {
        $model = $model ?? $this->visionModel;
        
        Log::info('[OllamaInference] Vision inference', [
            'model' => $model,
            'image_count' => count($images),
        ]);
        
        $options['images'] = $images;
        
        return $this->generate($prompt, $model, $options);
    }
    
    public function generateWithPrompt(
        string $promptKey,
        array $variables = [],
        ?string $model = null,
        array $options = []
    ): array {
        $prompt = $this->promptRegistry->resolve($promptKey, $variables);
        
        if (!$prompt) {
            return [
                'success' => false,
                'error' => "Prompt {$promptKey} not found",
            ];
        }
        
        return $this->generate($prompt, $model, $options);
    }
    
    public function chatWithHistory(
        array $history,
        string $newMessage,
        ?string $model = null,
        array $options = []
    ): array {
        $messages = array_merge($history, [
            ['role' => 'user', 'content' => $newMessage],
        ]);
        
        return $this->chat($messages, $model, $options);
    }
    
    public function setDefaultModel(string $model): self
    {
        $this->defaultModel = $model;
        Log::info('[OllamaInference] Default model set', ['model' => $model]);
        return $this;
    }
    
    public function setVisionModel(string $model): self
    {
        $this->visionModel = $model;
        Log::info('[OllamaInference] Vision model set', ['model' => $model]);
        return $this;
    }
    
    public function setReasoningModel(string $model): self
    {
        $this->reasoningModel = $model;
        Log::info('[OllamaInference] Reasoning model set', ['model' => $model]);
        return $this;
    }
    
    public function getStatus(): array
    {
        return [
            'enabled' => $this->client->isEnabled(),
            'default_model' => $this->defaultModel,
            'vision_model' => $this->visionModel,
            'reasoning_model' => $this->reasoningModel,
            'client' => $this->client->getStatus(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public static function make(
        ?OllamaClient $client = null,
        ?PromptRegistry $promptRegistry = null,
        ?AIConfigCenter $configCenter = null
    ): self {
        return new self($client, $promptRegistry, $configCenter);
    }
}

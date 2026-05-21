<?php

namespace App\AI\Providers\Ollama;

use App\AI\Admin\AIConfigCenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OllamaEmbedding
{
    protected OllamaClient $client;
    protected string $defaultModel;
    
    public const MODEL_NOMIC_EMBED_TEXT = 'nomic-embed-text';
    public const MODEL_MXBAI_EMBED_LARGE = 'mxbai-embed-large';
    public const MODEL_ALL_MINILM = 'all-minilm';
    
    public function __construct(?OllamaClient $client = null, ?AIConfigCenter $configCenter = null)
    {
        $this->client = $client ?? OllamaClient::make($configCenter);
        $configCenter = $configCenter ?? AIConfigCenter::make();
        $ollamaConfig = $configCenter->getProvider(AIConfigCenter::PROVIDER_OLLAMA);
        $this->defaultModel = $ollamaConfig['embedding_model'] ?? self::MODEL_NOMIC_EMBED_TEXT;
        
        Log::info('[OllamaEmbedding] Initialized', [
            'default_model' => $this->defaultModel,
        ]);
    }
    
    public function embed(string $text, ?string $model = null): array
    {
        $model = $model ?? $this->defaultModel;
        
        Log::debug('[OllamaEmbedding] Generating embedding', [
            'model' => $model,
            'text_length' => strlen($text),
        ]);
        
        $result = $this->client->embeddings($model, $text);
        
        if (!$result['success']) {
            Log::error('[OllamaEmbedding] Failed to generate embedding', [
                'error' => $result['error'] ?? 'Unknown error',
            ]);
            return ['success' => false, 'error' => $result['error'] ?? 'Unknown error'];
        }
        
        return [
            'success' => true,
            'embedding' => $result['embedding'],
            'model' => $model,
            'duration_ms' => $result['duration_ms'] ?? 0,
        ];
    }
    
    public function embedBatch(array $texts, ?string $model = null): array
    {
        $model = $model ?? $this->defaultModel;
        $results = [
            'started_at' => Carbon::now()->toDateTimeString(),
            'model' => $model,
            'total' => count($texts),
            'success' => 0,
            'failed' => 0,
            'embeddings' => [],
        ];
        
        foreach ($texts as $index => $text) {
            $embedResult = $this->embed($text, $model);
            
            if ($embedResult['success']) {
                $results['embeddings'][$index] = $embedResult['embedding'];
                $results['success']++;
            } else {
                $results['embeddings'][$index] = null;
                $results['failed']++;
            }
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        Log::info('[OllamaEmbedding] Batch embedding completed', [
            'total' => $results['total'],
            'success' => $results['success'],
            'failed' => $results['failed'],
        ]);
        
        return $results;
    }
    
    public function getEmbeddingSize(string $model): ?int
    {
        $sizes = [
            self::MODEL_NOMIC_EMBED_TEXT => 768,
            self::MODEL_MXBAI_EMBED_LARGE => 1024,
            self::MODEL_ALL_MINILM => 384,
        ];
        
        return $sizes[$model] ?? null;
    }
    
    public function setDefaultModel(string $model): self
    {
        $this->defaultModel = $model;
        Log::info('[OllamaEmbedding] Default model set', ['model' => $model]);
        return $this;
    }
    
    public static function make(?OllamaClient $client = null, ?AIConfigCenter $configCenter = null): self
    {
        return new self($client, $configCenter);
    }
}

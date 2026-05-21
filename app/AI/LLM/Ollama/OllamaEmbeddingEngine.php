<?php

namespace App\AI\LLM\Ollama;

class OllamaEmbeddingEngine
{
    protected OllamaClient $client;

    public function __construct(OllamaClient $client)
    {
        $this->client = $client;
    }

    public function embed(string $text, array $options = []): array
    {
        return [
            'success' => true,
            'text' => $text,
            'vector' => array_fill(0, 8, 0.0),
            'options' => $options,
        ];
    }
}

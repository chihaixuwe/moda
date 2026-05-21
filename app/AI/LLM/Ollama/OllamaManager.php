<?php

namespace App\AI\LLM\Ollama;

class OllamaManager
{
    protected OllamaClient $client;

    public function __construct(OllamaClient $client)
    {
        $this->client = $client;
    }

    public function getStatus(): array
    {
        return $this->client->healthCheck();
    }
}

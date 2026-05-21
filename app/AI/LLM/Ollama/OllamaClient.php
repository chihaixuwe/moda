<?php

namespace App\AI\LLM\Ollama;

class OllamaClient
{
    protected string $apiUrl;
    protected array $options;

    public function __construct(string $apiUrl, array $options = [])
    {
        $this->apiUrl = rtrim($apiUrl, '/');
        $this->options = $options;
    }

    public function request(string $endpoint, array $payload = []): array
    {
        return [
            'endpoint' => $endpoint,
            'payload' => $payload,
            'options' => $this->options,
        ];
    }

    public function healthCheck(): array
    {
        return $this->request('health');
    }
}

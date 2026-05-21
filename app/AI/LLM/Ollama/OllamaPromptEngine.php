<?php

namespace App\AI\LLM\Ollama;

class OllamaPromptEngine
{
    public function buildPrompt(string $template, array $context = []): string
    {
        return str_replace(array_map(fn($key) => "{{$key}}", array_keys($context)), array_values($context), $template);
    }
}

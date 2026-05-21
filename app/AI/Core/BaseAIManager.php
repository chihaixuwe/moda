<?php

namespace App\AI\Core;

abstract class BaseAIManager
{
    abstract public function analyze(): array;

    abstract public function actions(): array;

    abstract public function report(): array;

    public function executeActions(array $analysis = []): array
    {
        return [];
    }

    protected function success($title, $data = [])
    {
        return [
            'success' => true,
            'title' => $title,
            'data' => $data,
        ];
    }
}

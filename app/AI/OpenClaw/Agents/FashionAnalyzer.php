<?php

namespace App\AI\OpenClaw\Agents;

use App\AI\OpenClaw\Core\OpenClawBase;

class FashionAnalyzer extends OpenClawBase
{
    public function __construct()
    {
        parent::__construct('FashionAnalyzer');
    }

    public function runTask(array $params): array
    {
        $raw = $params['rawData'] ?? [];
        $parsed = [];
        foreach ($raw as $item) {
            $parsed[] = $this->parseItem($item);
        }

        $this->notifyAgent('DesignerAgent', ['parsed' => $parsed]);
        return ['count' => count($parsed), 'items' => array_slice($parsed, 0, 5)];
    }

    private function parseItem(array $item): array
    {
        return [
            'source' => $item['url'] ?? null,
            'title' => $item['text'] ?? '',
            'attributes' => [
                'colors' => [],
                'materials' => [],
                'season' => null,
            ],
        ];
    }
}

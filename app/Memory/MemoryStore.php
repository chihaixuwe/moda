<?php

namespace App\Memory;

class MemoryStore
{
    protected array $storage = [
        'conversation' => [],
        'trend' => [],
        'commerce' => [],
    ];

    public function save(string $scope, array $entry): void
    {
        if (! array_key_exists($scope, $this->storage)) {
            $this->storage[$scope] = [];
        }

        $this->storage[$scope][] = array_merge($entry, [
            'created_at' => now()->toDateTimeString(),
        ]);
    }

    public function recall(string $scope, int $limit = 20): array
    {
        return array_slice($this->storage[$scope] ?? [], -$limit, $limit);
    }

    public function search(string $scope, string $term): array
    {
        $items = $this->storage[$scope] ?? [];
        return array_filter($items, fn($item) => stripos(json_encode($item), $term) !== false);
    }
}

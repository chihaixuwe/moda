<?php

namespace App\Memory;

class MemoryEngine
{
    protected MemoryStore $store;

    public function __construct(MemoryStore $store)
    {
        $this->store = $store;
    }

    public function remember(string $scope, array $payload): void
    {
        $this->store->save($scope, $payload);
    }

    public function recall(string $scope, int $limit = 20): array
    {
        return $this->store->recall($scope, $limit);
    }

    public function search(string $scope, string $term): array
    {
        return $this->store->search($scope, $term);
    }
}

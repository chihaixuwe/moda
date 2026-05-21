<?php

namespace App\AI\MetaCivilization\Continuity;

use Illuminate\Support\Facades\Log;

class KnowledgePreservationMatrix
{
    protected string $matrixId;
    protected array $knowledgeEntries;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->matrixId = uniqid('knowledge_matrix_', true);
        $this->knowledgeEntries = [];
        $this->config = array_merge([
            'retention_rate' => 0.9,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function preserve(array $entry): array
    {
        $entryId = uniqid('knowledge_', true);
        $entryRecord = array_merge(['entry_id' => $entryId, 'preserved_at' => now()->toDateTimeString()], $entry);
        $this->knowledgeEntries[$entryId] = $entryRecord;
        Log::info('[KnowledgePreservationMatrix] Knowledge preserved', ['entry_id' => $entryId]);

        return $entryRecord;
    }

    public function getEntries(): array
    {
        return array_values($this->knowledgeEntries);
    }
}

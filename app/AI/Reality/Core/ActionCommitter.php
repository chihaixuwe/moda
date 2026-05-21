<?php

namespace App\AI\Reality\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ActionCommitter
{
    protected string $committerId;
    protected array $config;
    protected array $commitHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->committerId = uniqid('action_commit_', true);
        $this->config = array_merge([
            'persist_to_database' => false,
        ], $config);
        $this->commitHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getCommitterId(): string
    {
        return $this->committerId;
    }

    public function commit(array $intent, array $executionResult): array
    {
        Log::info("[ActionCommitter] Starting action commit", [
            'committer_id' => $this->committerId,
        ]);

        $commit = [
            'commit_id' => uniqid('commit_', true),
            'intent' => $intent,
            'execution_result' => $executionResult,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $commit['audit_trail'] = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'action_type' => $intent['type'] ?? 'unknown',
            'action' => $intent['action'] ?? 'unknown',
            'result_status' => $executionResult['result']['status'] ?? 'unknown',
        ];

        if ($this->config['persist_to_database']) {
            $commit['database_record'] = $this->persistToDatabase($commit);
        }

        $commit['status'] = 'committed';
        $commit['completed_at'] = Carbon::now()->toDateTimeString();

        $this->commitHistory[] = $commit;
        $this->updatedAt = Carbon::now();

        Log::info("[ActionCommitter] Action commit complete", [
            'commit_id' => $commit['commit_id'],
        ]);

        return $commit;
    }

    protected function persistToDatabase(array $commit): array
    {
        Log::info("[ActionCommitter] Persisting to database (mock)");

        return [
            'record_id' => uniqid('db_record_', true),
            'table' => 'ai_reality_actions',
            'status' => 'inserted',
        ];
    }

    public function getCommitHistory(): array
    {
        return $this->commitHistory;
    }

    public function getLatestCommit(): ?array
    {
        return end($this->commitHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'committer_id' => $this->committerId,
            'config' => $this->config,
            'commit_history_count' => count($this->commitHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Action Committer】\n";
        $text .= "Committer ID: {$this->committerId}\n";
        $text .= "Commit History: " . count($this->commitHistory) . "\n";
        $text .= "Persist to DB: " . ($this->config['persist_to_database'] ? 'Yes' : 'No') . "\n";

        return $text;
    }
}

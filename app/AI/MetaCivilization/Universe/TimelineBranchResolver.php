<?php

namespace App\AI\MetaCivilization\Universe;

use Illuminate\Support\Facades\Log;

class TimelineBranchResolver
{
    protected string $resolverId;
    protected array $branches;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->resolverId = uniqid('timeline_branch_', true);
        $this->config = array_merge([
            'branch_evaluation_threshold' => 0.7,
        ], $config);
        $this->branches = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function addBranch(string $branchId, array $data = []): void
    {
        $this->branches[$branchId] = array_merge(['branch_id' => $branchId, 'created_at' => now()->toDateTimeString()], $data);
        Log::info('[TimelineBranchResolver] Branch added', ['branch_id' => $branchId]);
    }

    public function resolveBestBranch(array $scores): ?array
    {
        arsort($scores);
        $best = key($scores);

        return $this->branches[$best] ?? null;
    }

    public function getBranches(): array
    {
        return array_values($this->branches);
    }
}

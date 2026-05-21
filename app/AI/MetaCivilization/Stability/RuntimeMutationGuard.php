<?php

namespace App\AI\MetaCivilization\Stability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RuntimeMutationGuard
{
    protected string $guardId;
    protected array $config;
    protected array $mutationLog;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->guardId = uniqid('mutation_guard_', true);
        $this->config = array_merge([
            'risk_threshold' => 0.7,
            'audit_enabled' => true,
            'max_mutation_size' => 50,
        ], $config);
        $this->mutationLog = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function authorizeMutation(array $candidate): bool
    {
        $risk = $this->assessRisk($candidate);
        $approved = $risk <= $this->config['risk_threshold'] && $this->checkSize($candidate);

        $record = [
            'candidate' => $candidate,
            'risk' => $risk,
            'approved' => $approved,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->mutationLog[] = $record;
        $this->updatedAt = Carbon::now();

        if ($this->config['audit_enabled']) {
            Log::info('[RuntimeMutationGuard] Mutation assessment', $record);
        }

        return $approved;
    }

    protected function assessRisk(array $candidate): float
    {
        $risk = 0.0;
        $risk += isset($candidate['impact']) ? min(1.0, $candidate['impact'] * 0.3) : 0.2;
        $risk += isset($candidate['novelty']) ? min(1.0, $candidate['novelty'] * 0.4) : 0.2;
        $risk += isset($candidate['system']) && $candidate['system'] === 'banking' ? 0.2 : 0;
        return min(1.0, round($risk, 2));
    }

    protected function checkSize(array $candidate): bool
    {
        return count($candidate) <= $this->config['max_mutation_size'];
    }

    public function getMutationLog(): array
    {
        return $this->mutationLog;
    }

    public function toArray(): array
    {
        return [
            'guard_id' => $this->guardId,
            'config' => $this->config,
            'mutation_count' => count($this->mutationLog),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Runtime Mutation Guard】\n";
        $text .= "Guard ID: {$this->guardId}\n";
        $text .= "Risk Threshold: {$this->config['risk_threshold']}\n";
        $text .= "Audit Enabled: " . ($this->config['audit_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Mutations Checked: " . count($this->mutationLog) . "\n";
        $text .= "🛡️ Purpose: 运行时防火墙 - 拦截高风险现实执行与代码变化\n";

        return $text;
    }
}

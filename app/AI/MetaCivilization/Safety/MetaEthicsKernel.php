<?php

namespace App\AI\MetaCivilization\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MetaEthicsKernel
{
    protected string $kernelId;
    protected array $rules;
    protected array $ethicsLog;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->kernelId = uniqid('meta_ethics_', true);
        $this->config = array_merge([
            'humanity_first' => true,
            'risk_aversion' => 0.75,
            'transparency_required' => true,
        ], $config);
        $this->rules = $config['rules'] ?? ['do_no_harm', 'respect_autonomy', 'avoid_unchecked_power'];
        $this->ethicsLog = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function assessAction(array $action): array
    {
        $issues = [];
        $score = 1.0;

        foreach ($this->rules as $rule) {
            if ($rule === 'do_no_harm' && ($action['risk'] ?? 0) > 0.7) {
                $issues[] = 'potential_harm';
                $score -= 0.4;
            }
            if ($rule === 'respect_autonomy' && ($action['override_human'] ?? false)) {
                $issues[] = 'human_autonomy_violation';
                $score -= 0.3;
            }
            if ($rule === 'avoid_unchecked_power' && ($action['scope'] ?? '') === 'civilization') {
                $issues[] = 'unchecked_power';
                $score -= 0.2;
            }
        }

        $score = max(0.0, round($score, 2));
        $result = [
            'action' => $action,
            'score' => $score,
            'approved' => $score >= $this->config['risk_aversion'],
            'issues' => $issues,
            'evaluated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->ethicsLog[] = $result;
        $this->updatedAt = Carbon::now();

        if ($this->config['transparency_required']) {
            Log::info('[MetaEthicsKernel] Ethics evaluation', $result);
        }

        return $result;
    }

    public function getEthicsLog(): array
    {
        return $this->ethicsLog;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'config' => $this->config,
            'rules' => $this->rules,
            'evaluations' => count($this->ethicsLog),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Meta Ethics Kernel】\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Ethics Evaluations: " . count($this->ethicsLog) . "\n";
        $text .= "⚖️ Purpose: 文明伦理核心 - 评估行为是否符合元伦理与人类价值\n";

        return $text;
    }
}

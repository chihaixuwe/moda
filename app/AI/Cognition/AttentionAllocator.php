<?php

namespace App\AI\Cognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AttentionAllocator
{
    protected string $allocatorId;

    protected array $attentionPool;

    protected array $priorityRules;

    protected array $attentionHistory;

    protected array $currentFocus;

    public const PRIORITY_CRITICAL = 1.0;
    public const PRIORITY_HIGH = 0.8;
    public const PRIORITY_MEDIUM = 0.5;
    public const PRIORITY_LOW = 0.2;

    public const RISK_VERY_HIGH = 0.9;
    public const RISK_HIGH = 0.7;
    public const RISK_MEDIUM = 0.5;
    public const RISK_LOW = 0.2;

    public function __construct()
    {
        $this->allocatorId = uniqid('attention_allocator_', true);
        $this->attentionPool = [
            'total_capacity' => 100,
            'allocated' => 0,
            'available' => 100,
        ];
        $this->priorityRules = $this->initializePriorityRules();
        $this->attentionHistory = [];
        $this->currentFocus = [];

        Log::info('[AttentionAllocator] Attention Allocator initialized', [
            'allocator_id' => $this->allocatorId,
        ]);
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializePriorityRules(): array
    {
        return [
            'urgency' => [
                'critical' => ['emergency', 'error', 'failure'],
                'multiplier' => 1.5,
            ],
            'user_initiated' => [
                'actions' => ['purchase', 'search', 'conversation', 'try_on'],
                'multiplier' => 1.3,
            ],
            'trend_sensitive' => [
                'triggers' => ['rapid_growth', 'sudden_decline', 'breakout'],
                'multiplier' => 1.2,
            ],
            'learning_value' => [
                'signals' => ['new_user', 'unusual_behavior', 'surprising_result'],
                'multiplier' => 1.1,
            ],
            'routine' => [
                'activities' => ['view', 'click', 'browse'],
                'multiplier' => 0.8,
            ],
        ];
    }

    public function allocate(array $stimuli): array
    {
        $allocationId = uniqid('attention_allocation_', true);

        Log::info('[AttentionAllocator] Allocating attention', [
            'allocation_id' => $allocationId,
            'stimuli_count' => count($stimuli),
        ]);

        $allocation = [
            'allocation_id' => $allocationId,
            'allocator_id' => $this->allocatorId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'pool_status' => $this->attentionPool,
            'stimuli' => [],
            'focus' => [],
            'ignored' => [],
            'summary' => [],
        ];

        $prioritized = $this->prioritizeStimuli($stimuli);
        $allocation['stimuli'] = $prioritized;

        $remainingCapacity = $this->attentionPool['available'];
        $focus = [];
        $ignored = [];

        foreach ($prioritized as $item) {
            $requiredAttention = $this->calculateAttentionCost($item);

            if ($remainingCapacity >= $requiredAttention && $item['priority'] >= 0.3) {
                $focus[] = [
                    'stimulus' => $item['stimulus'],
                    'priority' => $item['priority'],
                    'risk' => $item['risk'],
                    'allocated_attention' => $requiredAttention,
                ];
                $remainingCapacity -= $requiredAttention;
            } else {
                $ignored[] = [
                    'stimulus' => $item['stimulus'],
                    'priority' => $item['priority'],
                    'reason' => $item['priority'] < 0.3 ? 'low_priority' : 'capacity_exceeded',
                ];
            }
        }

        $allocation['focus'] = $focus;
        $allocation['ignored'] = $ignored;
        $allocation['summary'] = [
            'total_stimuli' => count($stimuli),
            'focus_count' => count($focus),
            'ignored_count' => count($ignored),
            'attention_utilized' => $this->attentionPool['available'] - $remainingCapacity,
            'remaining_capacity' => $remainingCapacity,
        ];

        $this->currentFocus = $focus;
        $this->recordAllocation($allocation);

        Log::info('[AttentionAllocator] Attention allocation complete', [
            'allocation_id' => $allocationId,
            'focus_count' => count($focus),
        ]);

        return $allocation;
    }

    protected function prioritizeStimuli(array $stimuli): array
    {
        $prioritized = [];

        foreach ($stimuli as $key => $stimulus) {
            $priority = $this->calculatePriority($stimulus);
            $risk = $this->assessRisk($stimulus);
            $value = $this->assessValue($stimulus);

            $adjustedPriority = $priority * (1 + $risk * 0.5 + $value * 0.3);

            $prioritized[] = [
                'stimulus_key' => $key,
                'stimulus' => $stimulus,
                'base_priority' => $priority,
                'risk' => $risk,
                'value' => $value,
                'priority' => min(1.0, $adjustedPriority),
            ];
        }

        usort($prioritized, fn($a, $b) => $b['priority'] <=> $a['priority']);

        return $prioritized;
    }

    protected function calculatePriority($stimulus): float
    {
        if (is_string($stimulus)) {
            $stimulusLower = strtolower($stimulus);
        } elseif (is_array($stimulus)) {
            $stimulusLower = strtolower(json_encode($stimulus));
        } else {
            $stimulusLower = '';
        }

        foreach ($this->priorityRules as $ruleName => $rule) {
            $triggers = array_merge(
                $rule['critical'] ?? [],
                $rule['actions'] ?? [],
                $rule['triggers'] ?? [],
                $rule['signals'] ?? [],
                $rule['activities'] ?? []
            );

            foreach ($triggers as $trigger) {
                if (str_contains($stimulusLower, strtolower($trigger))) {
                    return $rule['multiplier'] * 0.7;
                }
            }
        }

        return self::PRIORITY_LOW;
    }

    protected function assessRisk($stimulus): float
    {
        if (is_array($stimulus)) {
            if (isset($stimulus['risk'])) {
                return $stimulus['risk'];
            }
            if (isset($stimulus['type']) && in_array($stimulus['type'], ['error', 'failure', 'emergency'])) {
                return self::RISK_HIGH;
            }
        }

        if (is_string($stimulus)) {
            $lower = strtolower($stimulus);
            if (str_contains($lower, 'error') || str_contains($lower, 'fail') || str_contains($lower, 'emergency')) {
                return self::RISK_HIGH;
            }
            if (str_contains($lower, 'warning') || str_contains($lower, 'alert')) {
                return self::RISK_MEDIUM;
            }
        }

        return self::RISK_LOW;
    }

    protected function assessValue($stimulus): float
    {
        if (is_array($stimulus)) {
            if (isset($stimulus['value'])) {
                return $stimulus['value'];
            }
            if (isset($stimulus['type']) && in_array($stimulus['type'], ['purchase', 'trend', 'conversation'])) {
                return 0.8;
            }
        }

        if (is_string($stimulus)) {
            $lower = strtolower($stimulus);
            if (str_contains($lower, 'purchase') || str_contains($lower, 'trend')) {
                return 0.8;
            }
            if (str_contains($lower, 'search') || str_contains($lower, 'conversation')) {
                return 0.6;
            }
        }

        return 0.3;
    }

    protected function calculateAttentionCost(array $item): int
    {
        $priority = $item['priority'];
        $risk = $item['risk'];
        $baseCost = 5;

        return (int)($baseCost + ($priority * 20) + ($risk * 15));
    }

    protected function recordAllocation(array $allocation): void
    {
        $this->attentionHistory[] = [
            'allocation_id' => $allocation['allocation_id'],
            'timestamp' => Carbon::now()->toDateTimeString(),
            'focus_count' => count($allocation['focus']),
            'ignored_count' => count($allocation['ignored']),
        ];

        if (count($this->attentionHistory) > 1000) {
            array_shift($this->attentionHistory);
        }
    }

    public function getCurrentFocus(): array
    {
        return $this->currentFocus;
    }

    public function getAttentionPool(): array
    {
        return $this->attentionPool;
    }

    public function getRecentAllocations(int $limit = 10): array
    {
        return array_slice(array_reverse($this->attentionHistory), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'allocator_id' => $this->allocatorId,
            'attention_pool' => $this->attentionPool,
            'current_focus_count' => count($this->currentFocus),
            'history_count' => count($this->attentionHistory),
            'priority_rules' => $this->priorityRules,
        ];
    }
}

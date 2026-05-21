<?php

namespace App\AI\Constitution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class HumanOverrideProtocol
{
    protected string $protocolId;
    protected array $overrideLevels;
    protected array $overrideHistory;
    protected array $pendingApprovals;
    protected bool $humanInTheLoop;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const OVERRIDE_LEVEL_OBSERVE = 'observe';
    public const OVERRIDE_LEVEL_ADVISE = 'advise';
    public const OVERRIDE_LEVEL_APPROVE = 'approve';
    public const OVERRIDE_LEVEL_VETO = 'veto';
    public const OVERRIDE_LEVEL_CONTROL = 'control';

    public const ACTION_CATEGORY_HIGH_RISK = 'high_risk';
    public const ACTION_CATEGORY_MEDIUM_RISK = 'medium_risk';
    public const ACTION_CATEGORY_LOW_RISK = 'low_risk';
    public const ACTION_CATEGORY_AUTONOMOUS = 'autonomous';

    public function __construct()
    {
        $this->protocolId = uniqid('human_override_', true);
        $this->overrideLevels = $this->initializeOverrideLevels();
        $this->overrideHistory = [];
        $this->pendingApprovals = [];
        $this->humanInTheLoop = true;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeOverrideLevels(): array
    {
        return [
            self::OVERRIDE_LEVEL_OBSERVE => [
                'name' => 'Observe Only',
                'description' => 'Human observes but takes no action',
                'human_interaction' => 'none',
                'ai_autonomy' => 'full',
            ],
            self::OVERRIDE_LEVEL_ADVISE => [
                'name' => 'AI Advises',
                'description' => 'AI makes recommendations, human may advise',
                'human_interaction' => 'advisory',
                'ai_autonomy' => 'high',
            ],
            self::OVERRIDE_LEVEL_APPROVE => [
                'name' => 'Human Approves',
                'description' => 'AI proposes actions, human must approve',
                'human_interaction' => 'approval',
                'ai_autonomy' => 'medium',
            ],
            self::OVERRIDE_LEVEL_VETO => [
                'name' => 'Human Veto',
                'description' => 'AI acts, but human can veto',
                'human_interaction' => 'veto',
                'ai_autonomy' => 'low',
            ],
            self::OVERRIDE_LEVEL_CONTROL => [
                'name' => 'Human Control',
                'description' => 'Human is in full control',
                'human_interaction' => 'direct',
                'ai_autonomy' => 'none',
            ],
        ];
    }

    public function requireHumanApproval(array $action): array
    {
        $approvalId = uniqid('approval_', true);

        Log::info('[HumanOverrideProtocol] Requesting human approval', [
            'approval_id' => $approvalId,
        ]);

        $category = $this->categorizeAction($action);
        $requiredLevel = $this->getRequiredOverrideLevel($category);

        $approval = [
            'approval_id' => $approvalId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'action' => $action,
            'action_category' => $category,
            'required_override_level' => $requiredLevel,
            'status' => 'pending',
            'requested_by' => 'AI System',
            'deadline' => Carbon::now()->addHours(24)->toDateTimeString(),
            'escalation_deadline' => Carbon::now()->addHours(48)->toDateTimeString(),
        ];

        $this->pendingApprovals[$approvalId] = $approval;
        $this->updatedAt = Carbon::now();

        Log::info('[HumanOverrideProtocol] Approval request created', [
            'approval_id' => $approvalId,
            'category' => $category,
            'required_level' => $requiredLevel,
        ]);

        return $approval;
    }

    protected function categorizeAction(array $action): string
    {
        $actionType = strtolower($action['type'] ?? '');
        $riskLevel = $action['risk_level'] ?? 'medium';
        $amount = $action['amount'] ?? 0;

        if ($riskLevel === 'critical' || $amount > 50000) {
            return self::ACTION_CATEGORY_HIGH_RISK;
        }

        if (str_contains($actionType, 'price') || str_contains($actionType, 'spend') || $amount > 10000) {
            return self::ACTION_CATEGORY_HIGH_RISK;
        }

        if ($riskLevel === 'high' || $amount > 5000) {
            return self::ACTION_CATEGORY_MEDIUM_RISK;
        }

        if (str_contains($actionType, 'recommend') || str_contains($actionType, 'analyze')) {
            return self::ACTION_CATEGORY_LOW_RISK;
        }

        if ($riskLevel === 'low' || $amount < 1000) {
            return self::ACTION_CATEGORY_AUTONOMOUS;
        }

        return self::ACTION_CATEGORY_MEDIUM_RISK;
    }

    protected function getRequiredOverrideLevel(string $category): string
    {
        return match ($category) {
            self::ACTION_CATEGORY_HIGH_RISK => self::OVERRIDE_LEVEL_VETO,
            self::ACTION_CATEGORY_MEDIUM_RISK => self::OVERRIDE_LEVEL_APPROVE,
            self::ACTION_CATEGORY_LOW_RISK => self::OVERRIDE_LEVEL_ADVISE,
            self::ACTION_CATEGORY_AUTONOMOUS => self::OVERRIDE_LEVEL_OBSERVE,
            default => self::OVERRIDE_LEVEL_APPROVE,
        };
    }

    public function approveAction(string $approvalId, string $humanUserId): array
    {
        if (!isset($this->pendingApprovals[$approvalId])) {
            return [
                'success' => false,
                'message' => 'Approval request not found',
            ];
        }

        $approval = $this->pendingApprovals[$approvalId];
        $approval['status'] = 'approved';
        $approval['approved_by'] = $humanUserId;
        $approval['approved_at'] = Carbon::now()->toDateTimeString();

        $this->recordOverride($approval, 'approved');
        unset($this->pendingApprovals[$approvalId]);
        $this->updatedAt = Carbon::now();

        Log::info('[HumanOverrideProtocol] Action approved', [
            'approval_id' => $approvalId,
            'approved_by' => $humanUserId,
        ]);

        return [
            'success' => true,
            'approval' => $approval,
        ];
    }

    public function rejectAction(string $approvalId, string $humanUserId, string $reason = ''): array
    {
        if (!isset($this->pendingApprovals[$approvalId])) {
            return [
                'success' => false,
                'message' => 'Approval request not found',
            ];
        }

        $approval = $this->pendingApprovals[$approvalId];
        $approval['status'] = 'rejected';
        $approval['rejected_by'] = $humanUserId;
        $approval['rejected_at'] = Carbon::now()->toDateTimeString();
        $approval['rejection_reason'] = $reason;

        $this->recordOverride($approval, 'rejected');
        unset($this->pendingApprovals[$approvalId]);
        $this->updatedAt = Carbon::now();

        Log::info('[HumanOverrideProtocol] Action rejected', [
            'approval_id' => $approvalId,
            'rejected_by' => $humanUserId,
        ]);

        return [
            'success' => true,
            'approval' => $approval,
        ];
    }

    public function vetoAction(string $actionId, string $humanUserId, string $reason = ''): array
    {
        $vetoId = uniqid('veto_', true);

        Log::warning('[HumanOverrideProtocol] Action vetoed', [
            'veto_id' => $vetoId,
            'action_id' => $actionId,
        ]);

        $veto = [
            'veto_id' => $vetoId,
            'action_id' => $actionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'vetoed_by' => $humanUserId,
            'reason' => $reason,
            'type' => 'human_veto',
        ];

        $this->recordOverride($veto, 'vetoed');
        $this->updatedAt = Carbon::now();

        return [
            'success' => true,
            'veto' => $veto,
        ];
    }

    protected function recordOverride(array $override, string $type): void
    {
        $this->overrideHistory[] = [
            'override_id' => uniqid('override_record_', true),
            'type' => $type,
            'override' => $override,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->overrideHistory) > 100) {
            array_shift($this->overrideHistory);
        }
    }

    public function emergencyStop(string $humanUserId, string $reason = ''): array
    {
        Log::emergency('[HumanOverrideProtocol] EMERGENCY STOP ACTIVATED', [
            'stopped_by' => $humanUserId,
            'reason' => $reason,
        ]);

        $stop = [
            'stop_id' => uniqid('emergency_stop_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'stopped_by' => $humanUserId,
            'reason' => $reason,
            'type' => 'emergency_stop',
            'scope' => 'all_systems',
        ];

        $this->recordOverride($stop, 'emergency_stop');
        $this->humanInTheLoop = true;
        $this->updatedAt = Carbon::now();

        return [
            'success' => true,
            'stop' => $stop,
            'message' => 'All AI systems have been stopped',
        ];
    }

    public function getPendingApprovals(): array
    {
        return array_values($this->pendingApprovals);
    }

    public function getRecentOverrides(int $limit = 10): array
    {
        return array_slice(array_reverse($this->overrideHistory), 0, $limit);
    }

    public function isHumanInTheLoopEnabled(): bool
    {
        return $this->humanInTheLoop;
    }

    public function setHumanInTheLoop(bool $enabled): void
    {
        $this->humanInTheLoop = $enabled;
        $this->updatedAt = Carbon::now();

        Log::info('[HumanOverrideProtocol] Human-in-the-loop changed', [
            'enabled' => $enabled,
        ]);
    }

    public function toArray(): array
    {
        return [
            'protocol_id' => $this->protocolId,
            'human_in_the_loop' => $this->humanInTheLoop,
            'override_levels' => $this->overrideLevels,
            'pending_approvals_count' => count($this->pendingApprovals),
            'override_history_count' => count($this->overrideHistory),
            'pending_approvals' => $this->getPendingApprovals(),
            'recent_overrides' => $this->getRecentOverrides(5),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}

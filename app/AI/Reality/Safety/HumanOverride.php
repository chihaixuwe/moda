<?php

namespace App\AI\Reality\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class HumanOverride
{
    protected string $overrideId;
    protected array $config;
    protected array $pendingApprovals;
    protected array $approvalHistory;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->overrideId = uniqid('human_override_', true);
        $this->config = array_merge([
            'high_value_threshold' => 10000,
            'risky_action_types' => ['large_purchase', 'supplier_switch'],
            'approval_timeout' => 86400,
        ], $config);
        $this->pendingApprovals = [];
        $this->approvalHistory = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getOverrideId(): string
    {
        return $this->overrideId;
    }

    public function requiresApproval(array $action): bool
    {
        Log::info("[HumanOverride] Checking if action requires approval", [
            'override_id' => $this->overrideId,
            'action' => $action,
        ]);

        if ($this->isHighValueAction($action)) {
            Log::info("[HumanOverride] Action requires approval - high value", [
                'override_id' => $this->overrideId,
            ]);
            return true;
        }

        if ($this->isRiskyAction($action)) {
            Log::info("[HumanOverride] Action requires approval - risky type", [
                'override_id' => $this->overrideId,
            ]);
            return true;
        }

        return false;
    }

    protected function isHighValueAction(array $action): bool
    {
        $amount = $action['amount'] ?? $action['total'] ?? 0;
        return $amount >= $this->config['high_value_threshold'];
    }

    protected function isRiskyAction(array $action): bool
    {
        $actionType = $action['type'] ?? 'unknown';
        return in_array($actionType, $this->config['risky_action_types']);
    }

    public function requestApproval(array $action): array
    {
        $approvalRequest = [
            'approval_id' => uniqid('approval_', true),
            'action' => $action,
            'requested_at' => Carbon::now()->toDateTimeString(),
            'status' => 'pending',
            'timeout_at' => Carbon::now()->addSeconds($this->config['approval_timeout'])->toDateTimeString(),
        ];

        $this->pendingApprovals[] = $approvalRequest;
        $this->updatedAt = Carbon::now();

        Log::info("[HumanOverride] Approval requested", $approvalRequest);

        return $approvalRequest;
    }

    public function approve(string $approvalId): array
    {
        $approvalIndex = $this->findApprovalIndex($approvalId);

        if ($approvalIndex === null) {
            return [
                'success' => false,
                'error' => 'Approval request not found',
            ];
        }

        $approval = $this->pendingApprovals[$approvalIndex];
        $approval['status'] = 'approved';
        $approval['approved_at'] = Carbon::now()->toDateTimeString();

        unset($this->pendingApprovals[$approvalIndex]);
        $this->pendingApprovals = array_values($this->pendingApprovals);
        $this->approvalHistory[] = $approval;
        $this->updatedAt = Carbon::now();

        Log::info("[HumanOverride] Action approved", $approval);

        return [
            'success' => true,
            'approval' => $approval,
        ];
    }

    public function reject(string $approvalId, string $reason = ''): array
    {
        $approvalIndex = $this->findApprovalIndex($approvalId);

        if ($approvalIndex === null) {
            return [
                'success' => false,
                'error' => 'Approval request not found',
            ];
        }

        $approval = $this->pendingApprovals[$approvalIndex];
        $approval['status'] = 'rejected';
        $approval['rejected_at'] = Carbon::now()->toDateTimeString();
        $approval['rejection_reason'] = $reason;

        unset($this->pendingApprovals[$approvalIndex]);
        $this->pendingApprovals = array_values($this->pendingApprovals);
        $this->approvalHistory[] = $approval;
        $this->updatedAt = Carbon::now();

        Log::info("[HumanOverride] Action rejected", $approval);

        return [
            'success' => true,
            'approval' => $approval,
        ];
    }

    protected function findApprovalIndex(string $approvalId): ?int
    {
        foreach ($this->pendingApprovals as $index => $approval) {
            if ($approval['approval_id'] === $approvalId) {
                return $index;
            }
        }
        return null;
    }

    public function getPendingApprovals(): array
    {
        return $this->pendingApprovals;
    }

    public function getApprovalHistory(): array
    {
        return $this->approvalHistory;
    }

    public function toArray(): array
    {
        return [
            'override_id' => $this->overrideId,
            'config' => $this->config,
            'pending_count' => count($this->pendingApprovals),
            'history_count' => count($this->approvalHistory),
            'pending_approvals' => $this->pendingApprovals,
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Human Override】\n";
        $text .= "Override ID: {$this->overrideId}\n";
        $text .= "High Value Threshold: ¥" . number_format($this->config['high_value_threshold'], 2) . "\n";
        $text .= "Pending Approvals: " . count($this->pendingApprovals) . "\n";
        $text .= "Approval History: " . count($this->approvalHistory) . "\n";

        return $text;
    }
}

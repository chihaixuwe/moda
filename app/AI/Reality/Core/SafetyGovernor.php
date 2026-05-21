<?php

namespace App\AI\Reality\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SafetyGovernor
{
    protected string $governorId;
    protected array $config;
    protected array $validationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->governorId = uniqid('safety_', true);
        $this->config = array_merge([
            'max_payment_amount' => 1000000,
            'max_order_quantity' => 10000,
            'enable_hard_limits' => true,
        ], $config);
        $this->validationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGovernorId(): string
    {
        return $this->governorId;
    }

    public function validate(array $intent): array
    {
        Log::info("[SafetyGovernor] Starting safety validation", [
            'governor_id' => $this->governorId,
            'intent_type' => $intent['type'] ?? 'unknown',
        ]);

        $validation = [
            'validation_id' => uniqid('validation_', true),
            'intent' => $intent,
            'started_at' => Carbon::now()->toDateTimeString(),
            'checks' => [],
            'approved' => true,
            'reason' => null,
        ];

        $validation['checks']['limits'] = $this->checkLimits($intent);
        $validation['checks']['sanity'] = $this->checkSanity($intent);
        $validation['checks']['authorization'] = $this->checkAuthorization($intent);

        foreach ($validation['checks'] as $checkName => $checkResult) {
            if (!$checkResult['passed']) {
                $validation['approved'] = false;
                $validation['reason'] = $checkResult['reason'];
                break;
            }
        }

        $validation['completed_at'] = Carbon::now()->toDateTimeString();

        $this->validationHistory[] = $validation;
        $this->updatedAt = Carbon::now();

        Log::info("[SafetyGovernor] Safety validation complete", [
            'validation_id' => $validation['validation_id'],
            'approved' => $validation['approved'],
        ]);

        return $validation;
    }

    protected function checkLimits(array $intent): array
    {
        $type = $intent['type'] ?? 'unknown';
        $result = [
            'passed' => true,
            'reason' => null,
        ];

        if (!$this->config['enable_hard_limits']) {
            return $result;
        }

        if ($type === 'payment') {
            $amount = $intent['amount'] ?? 0;
            if ($amount > $this->config['max_payment_amount']) {
                $result['passed'] = false;
                $result['reason'] = "Payment amount ¥{$amount} exceeds limit of ¥{$this->config['max_payment_amount']}";
            }
        }

        if ($type === 'purchase') {
            $quantity = $intent['quantity'] ?? 0;
            if ($quantity > $this->config['max_order_quantity']) {
                $result['passed'] = false;
                $result['reason'] = "Order quantity {$quantity} exceeds limit of {$this->config['max_order_quantity']}";
            }
        }

        return $result;
    }

    protected function checkSanity(array $intent): array
    {
        $result = [
            'passed' => true,
            'reason' => null,
        ];

        $type = $intent['type'] ?? 'unknown';
        $validTypes = ['purchase', 'payment', 'inventory', 'logistics'];

        if (!in_array($type, $validTypes)) {
            $result['passed'] = false;
            $result['reason'] = "Invalid intent type: {$type}";
        }

        if (empty($intent['action'])) {
            $result['passed'] = false;
            $result['reason'] = "Intent action is required";
        }

        return $result;
    }

    protected function checkAuthorization(array $intent): array
    {
        return [
            'passed' => true,
            'reason' => null,
        ];
    }

    public function getValidationHistory(): array
    {
        return $this->validationHistory;
    }

    public function getLatestValidation(): ?array
    {
        return end($this->validationHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'governor_id' => $this->governorId,
            'config' => $this->config,
            'validation_history_count' => count($this->validationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Safety Governor】\n";
        $text .= "Governor ID: {$this->governorId}\n";
        $text .= "Validation History: " . count($this->validationHistory) . "\n";
        $text .= "Max Payment: ¥" . number_format($this->config['max_payment_amount'], 2) . "\n";
        $text .= "Max Order Qty: {$this->config['max_order_quantity']}\n";

        return $text;
    }
}

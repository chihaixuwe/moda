<?php

namespace App\AI\Browser;

use App\AI\Actions\ActionIntent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class BrowserExecutionGuard
{
    protected array $rules;
    protected array $violations;
    protected array $metadata;

    public function __construct()
    {
        $this->rules = $this->loadDefaultRules();
        $this->violations = [];
        $this->metadata = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function getRules(): array
    {
        return $this->rules;
    }

    public function getViolations(): array
    {
        return $this->violations;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function check(Collection $commands, ActionIntent $intent): array
    {
        $this->violations = [];
        $this->metadata = [];

        Log::info("[BrowserExecutionGuard] Starting check", [
            'command_count' => $commands->count(),
            'intent_id' => $intent->getIntentId(),
        ]);

        $allowed = true;
        $reason = null;

        foreach ($this->rules as $ruleId => $rule) {
            $ruleName = $rule['name'] ?? 'Unknown Rule';
            $ruleCheck = $rule['check'] ?? null;

            if (!$ruleCheck) {
                continue;
            }

            $result = $ruleCheck($commands, $intent, $this);

            if (!$result['allowed']) {
                $allowed = false;
                $reason = $result['reason'] ?? 'Unknown violation';

                $this->violations[] = [
                    'rule_id' => $ruleId,
                    'rule_name' => $ruleName,
                    'reason' => $reason,
                    'severity' => $rule['severity'] ?? 'high',
                ];

                Log::warning("[BrowserExecutionGuard] Rule violation", [
                    'rule_id' => $ruleId,
                    'rule_name' => $ruleName,
                    'reason' => $reason,
                ]);

                if (($rule['severity'] ?? 'high') === 'critical') {
                    break;
                }
            }
        }

        $this->metadata['checked_at'] = Carbon::now()->toDateTimeString();
        $this->metadata['violation_count'] = count($this->violations);
        $this->metadata['command_count'] = $commands->count();

        Log::info("[BrowserExecutionGuard] Check complete", [
            'allowed' => $allowed,
            'violation_count' => count($this->violations),
        ]);

        return [
            'allowed' => $allowed,
            'reason' => $reason,
            'violations' => $this->violations,
            'metadata' => $this->metadata,
        ];
    }

    protected function loadDefaultRules(): array
    {
        return [
            'no_delete_buttons' => [
                'name' => '禁止点击删除按钮',
                'description' => '防止 AI 误点删除按钮',
                'severity' => 'critical',
                'check' => function (Collection $commands, ActionIntent $intent, BrowserExecutionGuard $guard) {
                    foreach ($commands as $command) {
                        $type = $command->getType();
                        $selector = $command->get('selector', '');

                        if ($type === BrowserCommand::TYPE_CLICK) {
                            $selectorLower = strtolower($selector);
                            if (
                                str_contains($selectorLower, 'delete') ||
                                str_contains($selectorLower, 'remove') ||
                                str_contains($selectorLower, 'destroy') ||
                                str_contains($selectorLower, '取消') ||
                                str_contains($selectorLower, '删除')
                            ) {
                                return [
                                    'allowed' => false,
                                    'reason' => "禁止点击删除按钮: {$selector}",
                                ];
                            }
                        }
                    }

                    return ['allowed' => true];
                },
            ],
            'max_amount_limit' => [
                'name' => '金额限制',
                'description' => '防止超过金额限制',
                'severity' => 'high',
                'check' => function (Collection $commands, ActionIntent $intent, BrowserExecutionGuard $guard) {
                    $payload = $intent->getPayload();
                    $quantity = $payload['quantity'] ?? 0;
                    $unitPrice = $payload['unit_price'] ?? 100;
                    $totalAmount = $quantity * $unitPrice;

                    $maxAmount = 100000;

                    if ($totalAmount > $maxAmount) {
                        return [
                            'allowed' => false,
                            'reason' => "金额超过限制: {$totalAmount} > {$maxAmount}",
                        ];
                    }

                    return ['allowed' => true];
                },
            ],
            'no_duplicate_submit' => [
                'name' => '禁止重复提交',
                'description' => '防止重复提交订单',
                'severity' => 'high',
                'check' => function (Collection $commands, ActionIntent $intent, BrowserExecutionGuard $guard) {
                    $submitCount = 0;

                    foreach ($commands as $command) {
                        $type = $command->getType();
                        $selector = $command->get('selector', '');

                        if ($type === BrowserCommand::TYPE_CLICK) {
                            $selectorLower = strtolower($selector);
                            if (
                                str_contains($selectorLower, 'submit') ||
                                str_contains($selectorLower, '提交') ||
                                str_contains($selectorLower, 'checkout')
                            ) {
                                $submitCount++;
                            }
                        }
                    }

                    if ($submitCount > 1) {
                        return [
                            'allowed' => false,
                            'reason' => "重复提交检测: {$submitCount} 次",
                        ];
                    }

                    return ['allowed' => true];
                },
            ],
            'allowed_pages_only' => [
                'name' => '仅允许访问授权页面',
                'description' => '防止访问未授权页面',
                'severity' => 'high',
                'check' => function (Collection $commands, ActionIntent $intent, BrowserExecutionGuard $guard) {
                    $allowedDomains = [
                        'supplier.example.com',
                        '1688.com',
                        'taobao.com',
                    ];

                    foreach ($commands as $command) {
                        if ($command->getType() === BrowserCommand::TYPE_NAVIGATE) {
                            $url = $command->get('url', '');
                            $allowed = false;

                            foreach ($allowedDomains as $domain) {
                                if (str_contains($url, $domain)) {
                                    $allowed = true;
                                    break;
                                }
                            }

                            if (!$allowed) {
                                return [
                                    'allowed' => false,
                                    'reason' => "未授权的域名: {$url}",
                                ];
                            }
                        }
                    }

                    return ['allowed' => true];
                },
            ],
            'command_count_limit' => [
                'name' => '命令数量限制',
                'description' => '防止过多命令',
                'severity' => 'medium',
                'check' => function (Collection $commands, ActionIntent $intent, BrowserExecutionGuard $guard) {
                    $maxCommands = 50;

                    if ($commands->count() > $maxCommands) {
                        return [
                            'allowed' => false,
                            'reason' => "命令数量超过限制: {$commands->count()} > {$maxCommands}",
                        ];
                    }

                    return ['allowed' => true];
                },
            ],
        ];
    }

    public function registerRule(string $ruleId, array $rule): self
    {
        $this->rules[$ruleId] = $rule;
        return $this;
    }

    public function hasViolations(): bool
    {
        return !empty($this->violations);
    }

    public function getCriticalViolations(): array
    {
        return array_filter($this->violations, fn($v) => ($v['severity'] ?? '') === 'critical');
    }

    public function toArray(): array
    {
        return [
            'rules_count' => count($this->rules),
            'violations' => $this->violations,
            'violation_count' => count($this->violations),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Browser Execution Guard】\n";
        $text .= "规则数量: " . count($this->rules) . "\n";
        $text .= "违规数量: " . count($this->violations) . "\n";

        if (count($this->violations) > 0) {
            $text .= "\n违规列表:\n";
            foreach ($this->violations as $index => $violation) {
                $num = $index + 1;
                $ruleName = $violation['rule_name'] ?? 'Unknown';
                $severity = $violation['severity'] ?? 'high';
                $reason = $violation['reason'] ?? 'Unknown';
                $severityIcon = $severity === 'critical' ? '🔴' : ($severity === 'high' ? '🟡' : '🟢');

                $text .= "\n  {$severityIcon} [{$num}] {$ruleName}\n";
                $text .= "      原因: {$reason}\n";
            }
        }

        return $text;
    }
}

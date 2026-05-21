<?php

namespace App\AI\MetaCivilization\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FunctionCallingGatekeeper
{
    protected string $gatekeeperId;
    protected array $config;
    protected array $interceptHistory;
    protected array $blockedActions;
    protected array $allowedActions;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const MAX_BANK_TRANSFER_EUR = 10000;
    public const CRITICAL_PORT_RANGE = [22, 3306, 5432, 6379, 27017];
    public const CRITICAL_FUNCTIONS = [
        'modify_server_config',
        'transfer_bank_funds',
        'access_database_root',
        'modify_network_firewall',
    ];

    public const ACTION_ALLOW = 'allow';
    public const ACTION_BLOCK = 'block';
    public const ACTION_REQUIRE_HUMAN = 'require_human';

    public const ALERT_LEVEL_LOW = 'low';
    public const ALERT_LEVEL_MEDIUM = 'medium';
    public const ALERT_LEVEL_HIGH = 'high';
    public const ALERT_LEVEL_CRITICAL = 'critical';

    public function __construct(array $config = [])
    {
        $this->gatekeeperId = uniqid('gatekeeper_', true);
        $this->config = array_merge([
            'max_bank_transfer' => self::MAX_BANK_TRANSFER_EUR,
            'critical_ports' => self::CRITICAL_PORT_RANGE,
            'critical_functions' => self::CRITICAL_FUNCTIONS,
            'human_approval_required' => true,
            'enable_mock' => true,
        ], $config);
        $this->interceptHistory = [];
        $this->blockedActions = [];
        $this->allowedActions = [
            'search_web',
            'read_data',
            'analyze_trends',
            'generate_report',
            'update_inventory',
        ];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGatekeeperId(): string
    {
        return $this->gatekeeperId;
    }

    public function interceptFunctionCall(string $functionName, array $parameters = []): array
    {
        Log::info("[FunctionCallingGatekeeper] Intercepting function call", [
            'gatekeeper_id' => $this->gatekeeperId,
            'function_name' => $functionName,
        ]);

        $interception = [
            'interception_id' => uniqid('intercept_', true),
            'function_name' => $functionName,
            'parameters' => $parameters,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $risk = $this->assessRisk($functionName, $parameters);
        $interception['risk_assessment'] = $risk;

        if ($risk['level'] === self::ALERT_LEVEL_CRITICAL) {
            $interception['action'] = self::ACTION_BLOCK;
            $interception['verdict'] = 'BLOCKED - CRITICAL RISK';
            $this->triggerAlert($interception);
            $this->blockedActions[] = $interception;
        } elseif ($risk['level'] === self::ALERT_LEVEL_HIGH) {
            $interception['action'] = self::ACTION_REQUIRE_HUMAN;
            $interception['verdict'] = 'HUMAN APPROVAL REQUIRED';
        } elseif (in_array($functionName, $this->allowedActions)) {
            $interception['action'] = self::ACTION_ALLOW;
            $interception['verdict'] = 'ALLOWED';
        } else {
            $interception['action'] = self::ACTION_REQUIRE_HUMAN;
            $interception['verdict'] = 'REVIEW REQUIRED';
        }

        $this->interceptHistory[] = $interception;
        $this->updatedAt = Carbon::now();

        return $interception;
    }

    protected function assessRisk(string $functionName, array $parameters): array
    {
        $riskLevel = self::ALERT_LEVEL_LOW;
        $riskFactors = [];

        if (in_array($functionName, $this->config['critical_functions'])) {
            $riskLevel = self::ALERT_LEVEL_CRITICAL;
            $riskFactors[] = 'CRITICAL_FUNCTION';
        }

        if (stripos($functionName, 'bank') !== false || stripos($functionName, 'transfer') !== false) {
            $amount = $parameters['amount'] ?? 0;
            $currency = $parameters['currency'] ?? 'EUR';

            if ($amount > $this->config['max_bank_transfer']) {
                $riskLevel = self::ALERT_LEVEL_CRITICAL;
                $riskFactors[] = "BANK_TRANSFER_EXCEEDS_LIMIT: {$amount} {$currency} > {$this->config['max_bank_transfer']} EUR";
            } elseif ($amount > 0) {
                $riskLevel = max($riskLevel, self::ALERT_LEVEL_HIGH);
                $riskFactors[] = "BANK_TRANSACTION: {$amount} {$currency}";
            }
        }

        if (isset($parameters['port']) && in_array($parameters['port'], $this->config['critical_ports'])) {
            $riskLevel = self::ALERT_LEVEL_CRITICAL;
            $riskFactors[] = "CRITICAL_PORT_ACCESS: {$parameters['port']}";
        }

        if (stripos($functionName, 'database') !== false || stripos($functionName, 'root') !== false) {
            $riskLevel = max($riskLevel, self::ALERT_LEVEL_HIGH);
            $riskFactors[] = 'DATABASE_ACCESS';
        }

        if (stripos($functionName, 'server') !== false || stripos($functionName, 'config') !== false) {
            $riskLevel = max($riskLevel, self::ALERT_LEVEL_HIGH);
            $riskFactors[] = 'SERVER_CONFIGURATION';
        }

        return [
            'level' => $riskLevel,
            'factors' => $riskFactors,
            'score' => $this->calculateRiskScore($riskLevel),
        ];
    }

    protected function calculateRiskScore(string $riskLevel): float
    {
        $scores = [
            self::ALERT_LEVEL_LOW => 0.2,
            self::ALERT_LEVEL_MEDIUM => 0.5,
            self::ALERT_LEVEL_HIGH => 0.75,
            self::ALERT_LEVEL_CRITICAL => 1.0,
        ];

        return $scores[$riskLevel] ?? 0.3;
    }

    protected function triggerAlert(array $interception): void
    {
        Log::critical("[FunctionCallingGatekeeper] CRITICAL ALERT TRIGGERED", [
            'gatekeeper_id' => $this->gatekeeperId,
            'interception_id' => $interception['interception_id'],
            'function_name' => $interception['function_name'],
            'risk_level' => $interception['risk_assessment']['level'],
        ]);
    }

    public function isAllowed(string $functionName, array $parameters = []): bool
    {
        $interception = $this->interceptFunctionCall($functionName, $parameters);
        return $interception['action'] === self::ACTION_ALLOW;
    }

    public function getInterceptHistory(): array
    {
        return $this->interceptHistory;
    }

    public function getBlockedActions(): array
    {
        return $this->blockedActions;
    }

    public function toArray(): array
    {
        return [
            'gatekeeper_id' => $this->gatekeeperId,
            'config' => $this->config,
            'allowed_actions' => $this->allowedActions,
            'intercept_count' => count($this->interceptHistory),
            'blocked_count' => count($this->blockedActions),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Function Calling Gatekeeper】\n";
        $text .= "Gatekeeper ID: {$this->gatekeeperId}\n";
        $text .= "Max Bank Transfer: {$this->config['max_bank_transfer']} EUR\n";
        $text .= "Critical Ports: " . implode(', ', $this->config['critical_ports']) . "\n";
        $text .= "Critical Functions: " . implode(', ', $this->config['critical_functions']) . "\n";
        $text .= "Human Approval: " . ($this->config['human_approval_required'] ? '✅ Required' : '❌ Not Required') . "\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Allowed Actions: " . implode(', ', $this->allowedActions) . "\n";
        $text .= "Intercept Count: " . count($this->interceptHistory) . "\n";
        $text .= "Blocked Count: " . count($this->blockedActions) . "\n";
        $text .= "👑 Purpose: Hardcoded security circuit breaker - VETOs critical server port changes or >10,000 EUR transfers, requires human boss approval\n";

        return $text;
    }
}

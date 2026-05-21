<?php

namespace App\AI\MetaCognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CapabilityAwarenessEngine
{
    protected string $capabilityId;
    protected array $capabilities;
    protected array $limitations;
    protected array $knowledgeGaps;
    protected array $humanHelpRequests;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const CAPABILITY_LEVEL_NOVICE = 'novice';
    public const CAPABILITY_LEVEL_INTERMEDIATE = 'intermediate';
    public const CAPABILITY_LEVEL_EXPERT = 'expert';
    public const CAPABILITY_LEVEL_MASTER = 'master';

    public function __construct()
    {
        $this->capabilityId = uniqid('capability_', true);
        $this->capabilities = $this->getInitialCapabilities();
        $this->limitations = $this->getInitialLimitations();
        $this->knowledgeGaps = [];
        $this->humanHelpRequests = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromCache();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function getInitialCapabilities(): array
    {
        return [
            'code_generation' => [
                'name' => 'Code Generation',
                'level' => self::CAPABILITY_LEVEL_EXPERT,
                'confidence' => 0.85,
                'languages' => ['php', 'javascript', 'python'],
                'frameworks' => ['laravel', 'vue', 'react'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'code_analysis' => [
                'name' => 'Code Analysis',
                'level' => self::CAPABILITY_LEVEL_EXPERT,
                'confidence' => 0.9,
                'capabilities' => ['bug_detection', 'refactoring', 'optimization'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'data_analysis' => [
                'name' => 'Data Analysis',
                'level' => self::CAPABILITY_LEVEL_INTERMEDIATE,
                'confidence' => 0.75,
                'capabilities' => ['trend_analysis', 'pattern_recognition', 'statistical_analysis'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'design_generation' => [
                'name' => 'Design Generation',
                'level' => self::CAPABILITY_LEVEL_INTERMEDIATE,
                'confidence' => 0.7,
                'domains' => ['fashion', 'graphic', 'ui'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'recommendation' => [
                'name' => 'Recommendation Engine',
                'level' => self::CAPABILITY_LEVEL_EXPERT,
                'confidence' => 0.8,
                'types' => ['product', 'content', 'user'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'decision_making' => [
                'name' => 'Decision Making',
                'level' => self::CAPABILITY_LEVEL_INTERMEDIATE,
                'confidence' => 0.7,
                'domains' => ['pricing', 'inventory', 'marketing'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'natural_language' => [
                'name' => 'Natural Language',
                'level' => self::CAPABILITY_LEVEL_MASTER,
                'confidence' => 0.95,
                'languages' => ['zh', 'en'],
                'capabilities' => ['understanding', 'generation', 'translation'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
            'graph_operations' => [
                'name' => 'Graph Operations',
                'level' => self::CAPABILITY_LEVEL_INTERMEDIATE,
                'confidence' => 0.75,
                'capabilities' => ['querying', 'traversal', 'analysis'],
                'successful_uses' => 0,
                'last_used' => null,
            ],
        ];
    }

    protected function getInitialLimitations(): array
    {
        return [
            'hardware_design' => [
                'name' => 'Hardware Design',
                'reason' => 'No hardware design capabilities',
                'requires_human' => true,
            ],
            'legal_advice' => [
                'name' => 'Legal Advice',
                'reason' => 'Not qualified to provide legal advice',
                'requires_human' => true,
            ],
            'financial_audit' => [
                'name' => 'Financial Audit',
                'reason' => 'Requires human auditor certification',
                'requires_human' => true,
            ],
            'medical_diagnosis' => [
                'name' => 'Medical Diagnosis',
                'reason' => 'Not a licensed medical professional',
                'requires_human' => true,
            ],
            'real_world_physical' => [
                'name' => 'Physical World Actions',
                'reason' => 'Cannot perform physical actions in real world',
                'requires_human' => true,
            ],
        ];
    }

    public function assessCurrentCapabilities(array $executionResult): array
    {
        $capabilityUsed = $this->identifyCapabilityUsed($executionResult);
        $success = $executionResult['success'] ?? false;

        $result = [
            'capability_used' => $capabilityUsed,
            'new_capabilities' => [],
            'limitations' => [],
            'knowledge_gaps' => [],
            'needs_human' => false,
            'needs_stronger_model' => false,
        ];

        if ($capabilityUsed && isset($this->capabilities[$capabilityUsed])) {
            $this->updateCapabilityUsage($capabilityUsed, $success);
        }

        if (!$success) {
            $gap = $this->identifyKnowledgeGap($executionResult);
            if ($gap) {
                $result['knowledge_gaps'][] = $gap;
                $this->knowledgeGaps[] = $gap;
            }

            $result['needs_human'] = $this->shouldRequestHumanHelp($executionResult);
            $result['needs_stronger_model'] = $this->needsStrongerModel($executionResult);

            if ($result['needs_human']) {
                $this->recordHumanHelpRequest($executionResult);
            }
        }

        $result['limitations'] = $this->getActiveLimitations($executionResult);

        return $result;
    }

    protected function identifyCapabilityUsed(array $executionResult): ?string
    {
        $action = strtolower($executionResult['action'] ?? '');
        $method = strtolower($executionResult['method'] ?? '');

        $capabilityMap = [
            'code' => 'code_generation',
            'generate' => 'code_generation',
            'write' => 'code_generation',
            'analyze' => 'code_analysis',
            'refactor' => 'code_analysis',
            'optimize' => 'code_analysis',
            'data' => 'data_analysis',
            'trend' => 'data_analysis',
            'design' => 'design_generation',
            'recommend' => 'recommendation',
            'decision' => 'decision_making',
            'price' => 'decision_making',
            'graph' => 'graph_operations',
            'cypher' => 'graph_operations',
            'text' => 'natural_language',
            'translate' => 'natural_language',
        ];

        foreach ($capabilityMap as $keyword => $capability) {
            if (str_contains($action, $keyword) || str_contains($method, $keyword)) {
                return $capability;
            }
        }

        return null;
    }

    protected function updateCapabilityUsage(string $capability, bool $success): void
    {
        if (isset($this->capabilities[$capability])) {
            $this->capabilities[$capability]['successful_uses']++;
            $this->capabilities[$capability]['last_used'] = Carbon::now()->toDateTimeString();

            if ($success) {
                $this->capabilities[$capability]['confidence'] = min(1.0, $this->capabilities[$capability]['confidence'] + 0.01);
            } else {
                $this->capabilities[$capability]['confidence'] = max(0.0, $this->capabilities[$capability]['confidence'] - 0.02);
            }

            $this->updatedAt = Carbon::now();
            $this->saveToCache();
        }
    }

    protected function identifyKnowledgeGap(array $executionResult): ?array
    {
        $error = $executionResult['error'] ?? '';
        $gapType = null;
        $gapDescription = '';

        if (str_contains(strtolower($error), 'undefined') || str_contains(strtolower($error), 'not found')) {
            $gapType = 'missing_knowledge';
            $gapDescription = 'Missing knowledge about specific entity or concept';
        } elseif (str_contains(strtolower($error), 'timeout') || str_contains(strtolower($error), 'memory')) {
            $gapType = 'resource_limit';
            $gapDescription = 'Exceeded resource limits or capabilities';
        } elseif (str_contains(strtolower($error), 'permission') || str_contains(strtolower($error), 'denied')) {
            $gapType = 'access_restriction';
            $gapDescription = 'Access restricted or permission denied';
        }

        if ($gapType) {
            return [
                'gap_id' => uniqid('gap_', true),
                'type' => $gapType,
                'description' => $gapDescription,
                'error' => substr($error, 0, 200),
                'first_identified' => Carbon::now()->toDateTimeString(),
            ];
        }

        return null;
    }

    protected function shouldRequestHumanHelp(array $executionResult): bool
    {
        $error = $executionResult['error'] ?? '';
        $action = $executionResult['action'] ?? '';

        $humanHelpTriggers = [
            'legal',
            'financial audit',
            'medical',
            'physical action',
            'hardware design',
            'critical decision',
        ];

        foreach ($humanHelpTriggers as $trigger) {
            if (stripos($action, $trigger) !== false || stripos($error, $trigger) !== false) {
                return true;
            }
        }

        $consecutiveFailures = $this->getConsecutiveFailures();
        if ($consecutiveFailures >= 3) {
            return true;
        }

        return false;
    }

    protected function needsStrongerModel(array $executionResult): bool
    {
        $tokensUsed = $executionResult['tokens_used'] ?? 0;
        $complexity = $executionResult['complexity'] ?? 'medium';

        if ($tokensUsed > 8000) {
            return true;
        }

        if ($complexity === 'very_high' || $complexity === 'extreme') {
            return true;
        }

        return false;
    }

    protected function getConsecutiveFailures(): int
    {
        $count = 0;
        $recent = array_slice(array_reverse($this->humanHelpRequests), 0, 10);

        foreach ($recent as $request) {
            if ($request['type'] === 'failure') {
                $count++;
            } else {
                break;
            }
        }

        return $count;
    }

    protected function recordHumanHelpRequest(array $executionResult): void
    {
        $this->humanHelpRequests[] = [
            'request_id' => uniqid('help_request_', true),
            'type' => 'failure',
            'execution_result' => $executionResult,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->humanHelpRequests) > 100) {
            array_shift($this->humanHelpRequests);
        }

        $this->saveToCache();
    }

    protected function getActiveLimitations(array $executionResult): array
    {
        $activeLimitations = [];
        $action = strtolower($executionResult['action'] ?? '');

        foreach ($this->limitations as $key => $limitation) {
            if (str_contains($action, strtolower($limitation['name']))) {
                $activeLimitations[] = $limitation;
            }
        }

        return $activeLimitations;
    }

    public function canHandleTask(array $task): bool
    {
        $taskType = strtolower($task['type'] ?? '');
        $complexity = $task['complexity'] ?? 'medium';

        foreach ($this->limitations as $limitation) {
            if (str_contains($taskType, strtolower($limitation['name']))) {
                return false;
            }
        }

        if ($complexity === 'extreme') {
            return false;
        }

        return true;
    }

    public function getCapabilityMap(): array
    {
        $map = [];

        foreach ($this->capabilities as $key => $capability) {
            $map[$key] = [
                'name' => $capability['name'],
                'level' => $capability['level'],
                'confidence' => $capability['confidence'],
                'successful_uses' => $capability['successful_uses'],
                'last_used' => $capability['last_used'],
            ];
        }

        return $map;
    }

    protected function saveToCache(): void
    {
        Cache::put('capability_awareness:data', [
            'capabilities' => $this->capabilities,
            'limitations' => $this->limitations,
            'knowledge_gaps' => $this->knowledgeGaps,
            'human_help_requests' => $this->humanHelpRequests,
        ], 86400 * 7);
    }

    protected function loadFromCache(): void
    {
        $data = Cache::get('capability_awareness:data', []);
        $this->capabilities = $data['capabilities'] ?? $this->capabilities;
        $this->limitations = $data['limitations'] ?? $this->limitations;
        $this->knowledgeGaps = $data['knowledge_gaps'] ?? [];
        $this->humanHelpRequests = $data['human_help_requests'] ?? [];
    }

    public function toArray(): array
    {
        return [
            'capability_id' => $this->capabilityId,
            'capabilities' => $this->getCapabilityMap(),
            'limitations' => array_values($this->limitations),
            'knowledge_gaps_count' => count($this->knowledgeGaps),
            'human_help_requests_count' => count($this->humanHelpRequests),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}

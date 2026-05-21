<?php

namespace App\AI\Cognitive\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FailureMemory
{
    protected string $memoryId;
    protected array $failures;
    protected array $failurePatterns;
    protected array $lessonsLearned;
    protected array $negativeRewards;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const SEVERITY_CRITICAL = 'critical';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_LOW = 'low';

    public const TYPE_SYNTAX_ERROR = 'syntax_error';
    public const TYPE_RUNTIME_ERROR = 'runtime_error';
    public const TYPE_LOGIC_ERROR = 'logic_error';
    public const TYPE_PERFORMANCE_ERROR = 'performance_error';
    public const TYPE_BUSINESS_ERROR = 'business_error';

    public function __construct()
    {
        $this->memoryId = uniqid('failure_memory_', true);
        $this->failures = [];
        $this->failurePatterns = [];
        $this->lessonsLearned = [];
        $this->negativeRewards = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromStorage();
    }

    public static function make(): self
    {
        return new self();
    }

    public function recordFailure(array $failureData): array
    {
        $failureId = uniqid('failure_', true);

        $failure = [
            'failure_id' => $failureId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'type' => $failureData['type'] ?? self::TYPE_RUNTIME_ERROR,
            'severity' => $failureData['severity'] ?? self::SEVERITY_MEDIUM,
            'error_message' => $failureData['error_message'] ?? '',
            'stack_trace' => $failureData['stack_trace'] ?? '',
            'context' => $failureData['context'] ?? [],
            'file_path' => $failureData['file_path'] ?? '',
            'line_number' => $failureData['line_number'] ?? null,
            'code_snippet' => $failureData['code_snippet'] ?? '',
            'ai_action' => $failureData['ai_action'] ?? '',
            'ai_prompt' => $failureData['ai_prompt'] ?? '',
            'ai_response' => $failureData['ai_response'] ?? '',
            'negative_reward' => $this->calculateNegativeReward($failureData),
        ];

        $this->failures[$failureId] = $failure;
        $this->negativeRewards[] = [
            'failure_id' => $failureId,
            'reward' => $failure['negative_reward'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->extractFailurePatterns($failure);
        $this->extractLessons($failure);
        $this->saveToStorage();
        $this->updatedAt = Carbon::now();

        Log::warning('[FailureMemory] Failure recorded', [
            'failure_id' => $failureId,
            'type' => $failure['type'],
            'severity' => $failure['severity'],
            'negative_reward' => $failure['negative_reward'],
        ]);

        return $failure;
    }

    protected function calculateNegativeReward(array $failureData): float
    {
        $severityMultiplier = match ($failureData['severity'] ?? self::SEVERITY_MEDIUM) {
            self::SEVERITY_CRITICAL => 1.0,
            self::SEVERITY_HIGH => 0.7,
            self::SEVERITY_MEDIUM => 0.4,
            self::SEVERITY_LOW => 0.1,
            default => 0.5,
        };

        $typeMultiplier = match ($failureData['type'] ?? self::TYPE_RUNTIME_ERROR) {
            self::TYPE_SYNTAX_ERROR => 1.0,
            self::TYPE_RUNTIME_ERROR => 0.8,
            self::TYPE_LOGIC_ERROR => 0.9,
            self::TYPE_PERFORMANCE_ERROR => 0.5,
            self::TYPE_BUSINESS_ERROR => 0.7,
            default => 0.5,
        };

        $baseReward = $severityMultiplier * $typeMultiplier;
        $recurrencePenalty = $this->calculateRecurrencePenalty($failureData);

        return min(1.0, $baseReward + $recurrencePenalty);
    }

    protected function calculateRecurrencePenalty(array $failureData): float
    {
        $errorFingerprint = $this->generateErrorFingerprint($failureData);
        $recurrenceCount = 0;

        foreach ($this->failures as $failure) {
            if (($failure['error_fingerprint'] ?? '') === $errorFingerprint) {
                $recurrenceCount++;
            }
        }

        return min(0.5, $recurrenceCount * 0.1);
    }

    protected function generateErrorFingerprint(array $failureData): string
    {
        $components = [
            $failureData['type'] ?? '',
            $failureData['error_message'] ?? '',
            $failureData['file_path'] ?? '',
            $failureData['line_number'] ?? '',
        ];

        return hash('sha256', implode('|', $components));
    }

    protected function extractFailurePatterns(array $failure): void
    {
        $patternId = $this->generateErrorFingerprint($failure);

        if (!isset($this->failurePatterns[$patternId])) {
            $this->failurePatterns[$patternId] = [
                'pattern_id' => $patternId,
                'type' => $failure['type'],
                'error_fingerprint' => $patternId,
                'first_occurrence' => $failure['timestamp'],
                'last_occurrence' => $failure['timestamp'],
                'occurrence_count' => 1,
                'total_negative_reward' => $failure['negative_reward'],
                'example_failures' => [$failure['failure_id']],
            ];
        } else {
            $this->failurePatterns[$patternId]['last_occurrence'] = $failure['timestamp'];
            $this->failurePatterns[$patternId]['occurrence_count']++;
            $this->failurePatterns[$patternId]['total_negative_reward'] += $failure['negative_reward'];
            $this->failurePatterns[$patternId]['example_failures'][] = $failure['failure_id'];

            if (count($this->failurePatterns[$patternId]['example_failures']) > 5) {
                array_shift($this->failurePatterns[$patternId]['example_failures']);
            }
        }
    }

    protected function extractLessons(array $failure): void
    {
        $lessonId = uniqid('lesson_', true);

        $lesson = [
            'lesson_id' => $lessonId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'failure_id' => $failure['failure_id'],
            'type' => $failure['type'],
            'severity' => $failure['severity'],
            'error_summary' => substr($failure['error_message'], 0, 200),
            'what_went_wrong' => $this->generateWhatWentWrong($failure),
            'how_to_avoid' => $this->generateHowToAvoid($failure),
            'corrective_action' => $this->generateCorrectiveAction($failure),
            'learning_strength' => 1.0 - $failure['negative_reward'],
        ];

        $this->lessonsLearned[$lessonId] = $lesson;
    }

    protected function generateWhatWentWrong(array $failure): string
    {
        $type = $failure['type'] ?? self::TYPE_RUNTIME_ERROR;

        return match ($type) {
            self::TYPE_SYNTAX_ERROR => '代码存在语法错误，导致无法编译或解析',
            self::TYPE_RUNTIME_ERROR => '代码在运行时发生异常或崩溃',
            self::TYPE_LOGIC_ERROR => '代码逻辑有缺陷，产生了错误的结果',
            self::TYPE_PERFORMANCE_ERROR => '代码执行效率过低或资源消耗过大',
            self::TYPE_BUSINESS_ERROR => '代码违反了业务规则或产生了不正确的业务结果',
            default => '代码执行过程中出现了问题',
        };
    }

    protected function generateHowToAvoid(array $failure): string
    {
        $type = $failure['type'] ?? self::TYPE_RUNTIME_ERROR;

        return match ($type) {
            self::TYPE_SYNTAX_ERROR => '在保存代码前进行语法检查，使用 IDE 的实时语法检测',
            self::TYPE_RUNTIME_ERROR => '添加全面的错误处理，在修改前先理解现有代码的执行流程',
            self::TYPE_LOGIC_ERROR => '编写单元测试，在修改后验证业务逻辑的正确性',
            self::TYPE_PERFORMANCE_ERROR => '在修改前评估性能影响，避免 N+1 查询和不必要的计算',
            self::TYPE_BUSINESS_ERROR => '充分理解业务需求，在修改前验证业务规则',
            default => '在修改代码前仔细分析，在修改后充分测试',
        };
    }

    protected function generateCorrectiveAction(array $failure): string
    {
        $actions = [
            '立即回滚到上一个稳定版本',
            '分析错误日志找出根本原因',
            '编写测试用例覆盖该场景',
            '修复问题并进行回归测试',
            '将教训记录到知识库中',
        ];

        return implode(' → ', $actions);
    }

    public function getRecentFailures(int $limit = 10): array
    {
        $sorted = $this->failures;
        usort($sorted, fn($a, $b) => strtotime($b['timestamp']) <=> strtotime($a['timestamp']));
        return array_slice($sorted, 0, $limit);
    }

    public function getTopFailurePatterns(int $limit = 5): array
    {
        $patterns = $this->failurePatterns;
        usort($patterns, fn($a, $b) => $b['total_negative_reward'] <=> $a['total_negative_reward']);
        return array_slice($patterns, 0, $limit);
    }

    public function getLessonsLearned(int $limit = 10): array
    {
        $lessons = $this->lessonsLearned;
        usort($lessons, fn($a, $b) => $b['learning_strength'] <=> $a['learning_strength']);
        return array_slice($lessons, 0, $limit);
    }

    public function getAvoidanceContext(): string
    {
        $lessons = $this->getLessonsLearned(5);
        $patterns = $this->getTopFailurePatterns(3);

        $context = "【AI 失败记忆与经验教训】\n\n";
        $context .= "最近的关键错误模式：\n";

        foreach ($patterns as $i => $pattern) {
            $context .= ($i + 1) . ". {$pattern['type']} (发生 {$pattern['occurrence_count']} 次)\n";
        }

        $context .= "\n必须遵守的经验教训：\n";

        foreach ($lessons as $i => $lesson) {
            $context .= ($i + 1) . ". {$lesson['how_to_avoid']}\n";
        }

        return $context;
    }

    public function getNegativeRewardSum(): float
    {
        return array_sum(array_column($this->negativeRewards, 'reward'));
    }

    public function getFailureStats(): array
    {
        $stats = [
            'total_failures' => count($this->failures),
            'total_negative_reward' => $this->getNegativeRewardSum(),
            'critical_count' => 0,
            'high_count' => 0,
            'medium_count' => 0,
            'low_count' => 0,
            'pattern_count' => count($this->failurePatterns),
            'lessons_count' => count($this->lessonsLearned),
        ];

        foreach ($this->failures as $failure) {
            $key = strtolower($failure['severity']) . '_count';
            if (isset($stats[$key])) {
                $stats[$key]++;
            }
        }

        return $stats;
    }

    protected function loadFromStorage(): void
    {
        try {
            if (Storage::disk('local')->exists('ai/failure_memory.json')) {
                $data = json_decode(Storage::disk('local')->get('ai/failure_memory.json'), true);
                $this->failures = $data['failures'] ?? [];
                $this->failurePatterns = $data['failure_patterns'] ?? [];
                $this->lessonsLearned = $data['lessons_learned'] ?? [];
                $this->negativeRewards = $data['negative_rewards'] ?? [];
            }
        } catch (\Exception $e) {
            Log::error('[FailureMemory] Failed to load from storage', ['error' => $e->getMessage()]);
        }
    }

    protected function saveToStorage(): void
    {
        try {
            $data = [
                'memory_id' => $this->memoryId,
                'failures' => $this->failures,
                'failure_patterns' => $this->failurePatterns,
                'lessons_learned' => $this->lessonsLearned,
                'negative_rewards' => $this->negativeRewards,
                'saved_at' => Carbon::now()->toDateTimeString(),
            ];

            Storage::disk('local')->put('ai/failure_memory.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Exception $e) {
            Log::error('[FailureMemory] Failed to save to storage', ['error' => $e->getMessage()]);
        }
    }

    public function toArray(): array
    {
        return [
            'memory_id' => $this->memoryId,
            'stats' => $this->getFailureStats(),
            'recent_failures' => $this->getRecentFailures(5),
            'top_patterns' => $this->getTopFailurePatterns(3),
            'lessons' => $this->getLessonsLearned(5),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}

<?php

namespace App\AI\Cognitive\Evolution;

use App\AI\Cognitive\Memory\OrganizationalMemory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CodeTrainingDatasetGenerator
{
    protected string $datasetId;
    protected array $config;
    protected OrganizationalMemory $organizationalMemory;
    protected array $codeSamples;
    protected array $actionPlans;
    protected array $bestPractices;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(OrganizationalMemory $organizationalMemory, array $config = [])
    {
        $this->datasetId = uniqid('dataset_', true);
        $this->config = array_merge([
            'samples_per_day' => 100,
            'max_tokens_per_sample' => 4096,
            'quality_threshold' => 0.8,
            'include_context' => true,
        ], $config);
        $this->organizationalMemory = $organizationalMemory;
        $this->codeSamples = [];
        $this->actionPlans = [];
        $this->bestPractices = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromStorage();
    }

    public static function make(OrganizationalMemory $organizationalMemory, array $config = []): self
    {
        return new self($organizationalMemory, $config);
    }

    public function generateDailyDataset(): array
    {
        Log::info('[CodeTrainingDatasetGenerator] Generating daily training dataset');

        $this->collectPerfectCodeSamples();
        $this->collectBestActionPlans();
        $this->extractBestPractices();

        $dataset = $this->buildTrainingDataset();
        $this->saveDataset($dataset);
        $this->updatedAt = Carbon::now();

        Log::info('[CodeTrainingDatasetGenerator] Daily dataset generated', [
            'dataset_id' => $this->datasetId,
            'samples_count' => count($dataset['samples']),
        ]);

        return $dataset;
    }

    protected function collectPerfectCodeSamples(): void
    {
        $this->codeSamples = [];

        foreach ($this->getSourceDirectories() as $dir) {
            $this->scanDirectoryForCode($dir);
        }

        usort($this->codeSamples, fn($a, $b) => $b['quality_score'] <=> $a['quality_score']);
        $this->codeSamples = array_slice($this->codeSamples, 0, $this->config['samples_per_day']);
    }

    protected function scanDirectoryForCode(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $sample = $this->analyzeCodeFile($file->getPathname());
                if ($sample && $sample['quality_score'] >= $this->config['quality_threshold']) {
                    $this->codeSamples[] = $sample;
                }
            }
        }
    }

    protected function getSourceDirectories(): array
    {
        return [
            base_path('app/AI'),
            base_path('app/Models'),
            base_path('app/Http/Controllers'),
        ];
    }

    protected function analyzeCodeFile(string $filePath): ?array
    {
        $content = file_get_contents($filePath);

        if (strlen($content) > $this->config['max_tokens_per_sample'] * 4) {
            return null;
        }

        $qualityScore = $this->calculateCodeQuality($content, $filePath);

        if ($qualityScore < 0.5) {
            return null;
        }

        return [
            'sample_id' => uniqid('code_sample_', true),
            'file_path' => $filePath,
            'relative_path' => $this->getRelativePath($filePath),
            'content' => $content,
            'quality_score' => $qualityScore,
            'code_style' => $this->detectCodeStyle($content),
            'patterns' => $this->extractPatterns($content),
            'collected_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculateCodeQuality(string $content, string $filePath): float
    {
        $score = 0.5;

        if (str_contains($content, 'namespace')) {
            $score += 0.1;
        }

        if (preg_match('/use\s+[\w\\\\]+;/', $content)) {
            $score += 0.1;
        }

        if (preg_match('/class\s+\w+/', $content)) {
            $score += 0.1;
        }

        if (preg_match('/public\s+function\s+\w+\s*\(/', $content)) {
            $score += 0.1;
        }

        if (preg_match('/\/\*\*[\s\S]*?\*\//', $content)) {
            $score += 0.1;
        }

        if (str_contains($content, 'AI') || str_contains($content, 'Graph') || str_contains($content, 'Evolution')) {
            $score += 0.1;
        }

        if (preg_match('/\$this->[\w]+\s*=/', $content)) {
            $score += 0.05;
        }

        $lineCount = substr_count($content, "\n");
        if ($lineCount > 50 && $lineCount < 500) {
            $score += 0.05;
        }

        return min(1.0, $score);
    }

    protected function detectCodeStyle(string $content): string
    {
        $styles = [];

        if (preg_match('/class\s+\w+\s+extends/', $content)) {
            $styles[] = 'inheritance';
        }

        if (preg_match('/interface\s+\w+/', $content)) {
            $styles[] = 'interface';
        }

        if (preg_match('/trait\s+\w+/', $content)) {
            $styles[] = 'trait';
        }

        if (str_contains($content, 'Log::')) {
            $styles[] = 'logging';
        }

        if (str_contains($content, 'Cache::')) {
            $styles[] = 'caching';
        }

        if (str_contains($content, 'Carbon::')) {
            $styles[] = 'datetime';
        }

        return implode(', ', $styles) ?: 'standard';
    }

    protected function extractPatterns(string $content): array
    {
        $patterns = [];

        if (preg_match('/public\s+function\s+__construct\s*\(/', $content)) {
            $patterns[] = 'constructor_dependency_injection';
        }

        if (preg_match('/public\s+static\s+function\s+make\s*\(/', $content)) {
            $patterns[] = 'factory_pattern';
        }

        if (preg_match('/protected\s+\$\w+\s*=/', $content)) {
            $patterns[] = 'encapsulation';
        }

        if (preg_match('/foreach\s*\(\s*\$[\w]+\s+as\s+\$/', $content)) {
            $patterns[] = 'iterator_pattern';
        }

        if (preg_match('/try\s*\{[\s\S]*?catch\s*\(/', $content)) {
            $patterns[] = 'error_handling';
        }

        return $patterns;
    }

    protected function getRelativePath(string $filePath): string
    {
        $basePath = '/www/wwwroot/deepay.srl/';
        return str_replace($basePath, '', $filePath);
    }

    protected function collectBestActionPlans(): void
    {
        $this->actionPlans = [];

        $strategies = $this->organizationalMemory->retrieve(OrganizationalMemory::MEMORY_STRATEGY, 50);
        $optimalStructures = $this->organizationalMemory->retrieve(OrganizationalMemory::MEMORY_OPTIMAL, 50);

        foreach ($strategies as $strategy) {
            $this->actionPlans[] = [
                'plan_id' => uniqid('action_plan_', true),
                'type' => 'strategy',
                'content' => json_encode($strategy, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                'quality_score' => $strategy['quality'] ?? 0.7,
                'collected_at' => $strategy['stored_at'] ?? Carbon::now()->toDateTimeString(),
            ];
        }

        foreach ($optimalStructures as $structure) {
            $this->actionPlans[] = [
                'plan_id' => uniqid('action_plan_', true),
                'type' => 'optimal_structure',
                'content' => json_encode($structure, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                'quality_score' => $structure['efficiency'] ?? 0.8,
                'collected_at' => $structure['stored_at'] ?? Carbon::now()->toDateTimeString(),
            ];
        }
    }

    protected function extractBestPractices(): void
    {
        $this->bestPractices = [
            [
                'practice_id' => 'laravel_psr4',
                'title' => 'Laravel PSR-4 命名规范',
                'description' => '所有类必须遵循 PSR-4 命名空间规范，namespace 必须与目录结构一致',
                'example' => "namespace App\\AI\\Graph;\n\nclass KnowledgeGraphEngine\n{\n    // ...\n}",
            ],
            [
                'practice_id' => 'dependency_injection',
                'title' => '依赖注入模式',
                'description' => '使用构造函数注入依赖，配合静态 make() 工厂方法',
                'example' => "public function __construct(Neo4jManager \$neo4j)\n{\n    \$this->neo4j = \$neo4j;\n}\n\npublic static function make(): self\n{\n    return new self(app(Neo4jManager::class));\n}",
            ],
            [
                'practice_id' => 'ai_module_structure',
                'title' => 'AI 模块目录结构',
                'description' => 'AI 相关类统一放在 app/AI/ 目录下，按功能分子目录',
                'example' => "app/AI/\n├── Graph/\n│   ├── KnowledgeGraphEngine.php\n│   └── Neo4jManager.php\n├── Execution/\n│   ├── ExecutionEngine.php\n│   └── AutonomousDecisionEngine.php\n└── CEO/\n    └── AICEO.php",
            ],
            [
                'practice_id' => 'logging_conventions',
                'title' => '日志记录规范',
                'description' => '使用 Log 门面记录关键操作，包含 context 数组',
                'example' => "Log::info('[KnowledgeGraphEngine] Creating entity', [\n    'type' => \$type,\n    'id' => \$id,\n]);",
            ],
            [
                'practice_id' => 'carbon_dates',
                'title' => '日期时间处理',
                'description' => '所有日期时间使用 Carbon 类，统一格式为 toDateTimeString()',
                'example' => "use Carbon\\Carbon;\n\n\$timestamp = Carbon::now()->toDateTimeString();",
            ],
            [
                'practice_id' => 'base_ai_manager',
                'title' => 'BaseAIManager 继承',
                'description' => 'AI Manager 类继承 BaseAIManager 获得通用功能',
                'example' => "namespace App\\AI\\Core;\n\nclass CustomerAIManager extends BaseAIManager\n{\n    // 继承了 decision(), execute(), learn() 等方法\n}",
            ],
            [
                'practice_id' => 'data_engine_pattern',
                'title' => 'DataEngine 数据访问模式',
                'description' => '使用 DataEngine 系列类统一访问业务数据',
                'example' => "use App\\AI\\Core\\DataEngine\\ProductContext;\n\n\$productData = ProductContext::getProduct(\$productId);",
            ],
        ];
    }

    protected function buildTrainingDataset(): array
    {
        $samples = [];

        foreach ($this->codeSamples as $codeSample) {
            $samples[] = $this->createCodeTrainingSample($codeSample);
        }

        foreach ($this->actionPlans as $actionPlan) {
            $samples[] = $this->createActionPlanTrainingSample($actionPlan);
        }

        foreach ($this->bestPractices as $practice) {
            $samples[] = $this->createBestPracticeTrainingSample($practice);
        }

        return [
            'dataset_id' => $this->datasetId,
            'generated_at' => Carbon::now()->toDateTimeString(),
            'config' => $this->config,
            'samples_count' => count($samples),
            'samples' => $samples,
        ];
    }

    protected function createCodeTrainingSample(array $codeSample): array
    {
        $instruction = "请分析并学习以下高质量的 PHP 代码，这是普拉托华人服装批发项目的标准代码风格。";

        return [
            'sample_id' => $codeSample['sample_id'],
            'type' => 'code_completion',
            'instruction' => $instruction,
            'input' => "文件: {$codeSample['relative_path']}\n\n代码质量评分: {$codeSample['quality_score']}\n代码风格: {$codeSample['code_style']}\n\n",
            'output' => $codeSample['content'],
            'metadata' => [
                'file_path' => $codeSample['relative_path'],
                'quality_score' => $codeSample['quality_score'],
                'patterns' => $codeSample['patterns'],
            ],
        ];
    }

    protected function createActionPlanTrainingSample(array $actionPlan): array
    {
        $instruction = "请学习以下 AI 决策和行动方案，这是经过实践验证的最佳策略。";

        return [
            'sample_id' => $actionPlan['plan_id'],
            'type' => 'instruction_following',
            'instruction' => $instruction,
            'input' => "类型: {$actionPlan['type']}\n质量评分: {$actionPlan['quality_score']}\n\n",
            'output' => $actionPlan['content'],
            'metadata' => [
                'type' => $actionPlan['type'],
                'quality_score' => $actionPlan['quality_score'],
            ],
        ];
    }

    protected function createBestPracticeTrainingSample(array $practice): array
    {
        $instruction = "请牢记以下普拉托华人服装批发项目的编码规范和最佳实践。";

        return [
            'sample_id' => $practice['practice_id'],
            'type' => 'best_practice',
            'instruction' => $instruction,
            'input' => "标题: {$practice['title']}\n\n描述: {$practice['description']}\n\n",
            'output' => $practice['example'],
            'metadata' => [
                'practice_id' => $practice['practice_id'],
                'title' => $practice['title'],
            ],
        ];
    }

    protected function saveDataset(array $dataset): void
    {
        $date = Carbon::now()->format('Ymd');
        $fileName = "training_dataset_{$date}_{$this->datasetId}.json";

        try {
            Storage::disk('local')->put("ai/training_datasets/{$fileName}", json_encode($dataset, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $latestLink = 'ai/training_datasets/latest.json';
            Storage::disk('local')->put($latestLink, json_encode($dataset, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Exception $e) {
            Log::error('[CodeTrainingDatasetGenerator] Failed to save dataset', ['error' => $e->getMessage()]);
        }
    }

    public function getLatestDataset(): ?array
    {
        try {
            if (Storage::disk('local')->exists('ai/training_datasets/latest.json')) {
                return json_decode(Storage::disk('local')->get('ai/training_datasets/latest.json'), true);
            }
        } catch (\Exception $e) {
            Log::error('[CodeTrainingDatasetGenerator] Failed to load latest dataset', ['error' => $e->getMessage()]);
        }

        return null;
    }

    protected function loadFromStorage(): void
    {
    }

    public function exportForLoRA(string $outputPath = null): string
    {
        $dataset = $this->getLatestDataset() ?? $this->generateDailyDataset();

        $loraSamples = [];

        foreach ($dataset['samples'] as $sample) {
            $loraSamples[] = [
                'instruction' => $sample['instruction'],
                'input' => $sample['input'],
                'output' => $sample['output'],
            ];
        }

        $jsonlContent = '';
        foreach ($loraSamples as $sample) {
            $jsonlContent .= json_encode($sample, JSON_UNESCAPED_UNICODE) . "\n";
        }

        if ($outputPath === null) {
            $outputPath = storage_path('app/ai/training_datasets/lora_training_' . Carbon::now()->format('Ymd') . '.jsonl');
        }

        file_put_contents($outputPath, $jsonlContent);

        return $outputPath;
    }

    public function toArray(): array
    {
        return [
            'dataset_id' => $this->datasetId,
            'config' => $this->config,
            'code_samples_count' => count($this->codeSamples),
            'action_plans_count' => count($this->actionPlans),
            'best_practices_count' => count($this->bestPractices),
            'latest_dataset' => $this->getLatestDataset(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}

<?php

namespace App\AI\Infrastructure;

use App\AI\Prompts\FashionDesignPrompt;
use App\AI\Prompts\TrendAnalysisPrompt;
use App\AI\Prompts\StylistPrompt;
use App\AI\Prompts\BuyerPrompt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PromptRegistry
{
    public const CATEGORY_CREATIVE = 'creative';
    public const CATEGORY_ANALYTICAL = 'analytical';
    public const CATEGORY_PERSONALIZATION = 'personalization';
    public const CATEGORY_BUSINESS = 'business';

    protected array $prompts = [];
    protected array $promptVersions = [];
    protected array $performanceMetrics = [];

    public function __construct()
    {
        $this->registerBuiltInPrompts();
    }

    protected function registerBuiltInPrompts(): void
    {
        $this->register(
            FashionDesignPrompt::KEY,
            FashionDesignPrompt::getTemplate(),
            FashionDesignPrompt::getMetadata()
        );

        $this->register(
            TrendAnalysisPrompt::KEY,
            TrendAnalysisPrompt::getTemplate(),
            TrendAnalysisPrompt::getMetadata()
        );

        $this->register(
            StylistPrompt::KEY,
            StylistPrompt::getTemplate(),
            StylistPrompt::getMetadata()
        );

        $this->register(
            BuyerPrompt::KEY,
            BuyerPrompt::getTemplate(),
            BuyerPrompt::getMetadata()
        );
    }

    public function register(string $key, string $template, array $metadata = []): void
    {
        $version = $metadata['version'] ?? '1.0.0';
        
        $this->prompts[$key] = [
            'template' => $template,
            'metadata' => $metadata,
            'version' => $version,
            'created_at' => Carbon::now()->toDateTimeString(),
            'updated_at' => Carbon::now()->toDateTimeString(),
            'active' => true,
        ];

        if (!isset($this->promptVersions[$key])) {
            $this->promptVersions[$key] = [];
        }

        $this->promptVersions[$key][] = [
            'version' => $version,
            'template' => $template,
            'metadata' => $metadata,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info('[PromptRegistry] Prompt registered', [
            'key' => $key,
            'version' => $version,
        ]);
    }

    public function registerPrompt(string $key, string $template, array $metadata = []): void
    {
        $this->register($key, $template, $metadata);
    }

    public function resolve(string $key, array $variables = []): ?string
    {
        $prompt = $this->get($key);
        if (!$prompt || !$prompt['active']) {
            Log::warning('[PromptRegistry] Prompt not found or inactive', ['key' => $key]);
            return null;
        }

        $template = $prompt['template'];

        if (!empty($variables)) {
            foreach ($variables as $varKey => $varValue) {
                $placeholder = '{' . $varKey . '}';
                if (is_array($varValue)) {
                    $varValue = json_encode($varValue, JSON_UNESCAPED_UNICODE);
                }
                $template = str_replace($placeholder, (string)$varValue, $template);
            }
        }

        $this->recordUsage($key);

        return $template;
    }

    public function get(string $key): ?array
    {
        return $this->prompts[$key] ?? null;
    }

    public function getPrompt(string $key): ?array
    {
        return $this->get($key);
    }

    public function listPrompts(): array
    {
        return $this->prompts;
    }

    public function getTemplate(string $key): ?string
    {
        $prompt = $this->get($key);
        return $prompt['template'] ?? null;
    }

    public function getMetadata(string $key): ?array
    {
        $prompt = $this->get($key);
        return $prompt['metadata'] ?? null;
    }

    public function update(string $key, string $template, array $metadata = []): void
    {
        $existingPrompt = $this->get($key);
        if (!$existingPrompt) {
            throw new \InvalidArgumentException("Prompt {$key} not found");
        }

        $newVersion = $this->incrementVersion($existingPrompt['version']);
        $metadata['version'] = $newVersion;

        $this->promptVersions[$key][] = [
            'version' => $newVersion,
            'template' => $template,
            'metadata' => $metadata,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->prompts[$key] = [
            'template' => $template,
            'metadata' => array_merge($existingPrompt['metadata'], $metadata),
            'version' => $newVersion,
            'created_at' => $existingPrompt['created_at'],
            'updated_at' => Carbon::now()->toDateTimeString(),
            'active' => true,
        ];

        Log::info('[PromptRegistry] Prompt updated', [
            'key' => $key,
            'old_version' => $existingPrompt['version'],
            'new_version' => $newVersion,
        ]);
    }

    public function list(?string $category = null): array
    {
        if ($category === null) {
            return $this->prompts;
        }

        return array_filter($this->prompts, function ($prompt) use ($category) {
            return ($prompt['metadata']['category'] ?? null) === $category;
        });
    }

    public function listByCategory(): array
    {
        $categorized = [
            self::CATEGORY_CREATIVE => [],
            self::CATEGORY_ANALYTICAL => [],
            self::CATEGORY_PERSONALIZATION => [],
            self::CATEGORY_BUSINESS => [],
        ];

        foreach ($this->prompts as $key => $prompt) {
            $category = $prompt['metadata']['category'] ?? 'other';
            if (isset($categorized[$category])) {
                $categorized[$category][$key] = $prompt;
            }
        }

        return $categorized;
    }

    public function getVersions(string $key): array
    {
        return $this->promptVersions[$key] ?? [];
    }

    public function rollback(string $key, string $version): void
    {
        $versions = $this->getVersions($key);
        $targetVersion = null;

        foreach ($versions as $v) {
            if ($v['version'] === $version) {
                $targetVersion = $v;
                break;
            }
        }

        if (!$targetVersion) {
            throw new \InvalidArgumentException("Version {$version} not found for prompt {$key}");
        }

        $this->update($key, $targetVersion['template'], $targetVersion['metadata']);

        Log::info('[PromptRegistry] Prompt rolled back', [
            'key' => $key,
            'version' => $version,
        ]);
    }

    public function deactivate(string $key): void
    {
        if (!isset($this->prompts[$key])) {
            throw new \InvalidArgumentException("Prompt {$key} not found");
        }

        $this->prompts[$key]['active'] = false;
        $this->prompts[$key]['updated_at'] = Carbon::now()->toDateTimeString();

        Log::info('[PromptRegistry] Prompt deactivated', ['key' => $key]);
    }

    public function activate(string $key): void
    {
        if (!isset($this->prompts[$key])) {
            throw new \InvalidArgumentException("Prompt {$key} not found");
        }

        $this->prompts[$key]['active'] = true;
        $this->prompts[$key]['updated_at'] = Carbon::now()->toDateTimeString();

        Log::info('[PromptRegistry] Prompt activated', ['key' => $key]);
    }

    protected function recordUsage(string $key): void
    {
        if (!isset($this->performanceMetrics[$key])) {
            $this->performanceMetrics[$key] = [
                'usage_count' => 0,
                'last_used_at' => null,
                'success_rate' => 0.0,
                'average_response_time' => 0.0,
            ];
        }

        $this->performanceMetrics[$key]['usage_count']++;
        $this->performanceMetrics[$key]['last_used_at'] = Carbon::now()->toDateTimeString();
    }

    public function recordPerformance(string $key, float $responseTime, bool $success = true): void
    {
        if (!isset($this->performanceMetrics[$key])) {
            $this->recordUsage($key);
        }

        $metrics = &$this->performanceMetrics[$key];
        $totalCount = $metrics['usage_count'];
        $oldSuccessRate = $metrics['success_rate'];
        $oldAvgTime = $metrics['average_response_time'];

        $successCount = $oldSuccessRate * ($totalCount - 1);
        if ($success) {
            $successCount++;
        }

        $metrics['success_rate'] = $successCount / $totalCount;
        $metrics['average_response_time'] = (($oldAvgTime * ($totalCount - 1)) + $responseTime) / $totalCount;
    }

    public function getPerformance(string $key): ?array
    {
        return $this->performanceMetrics[$key] ?? null;
    }

    public function getAllPerformance(): array
    {
        return $this->performanceMetrics;
    }

    protected function incrementVersion(string $version): string
    {
        $parts = explode('.', $version);
        if (count($parts) < 3) {
            $parts = ['1', '0', '0'];
        }
        
        $parts[2] = (int)$parts[2] + 1;
        
        return implode('.', $parts);
    }

    public function toArray(): array
    {
        return [
            'prompts' => $this->prompts,
            'performance' => $this->performanceMetrics,
            'categories' => $this->listByCategory(),
        ];
    }

    public static function make(): self
    {
        return new self();
    }
}

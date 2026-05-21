<?php

namespace App\AI\Cognitive\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TemporalAnchorControl
{
    protected string $controllerId;
    protected array $config;
    protected array $activeAnchors;
    protected array $anchorHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const TRIGGER_TIME_LIMIT = 'time_limit';
    public const TRIGGER_GENERATION_LIMIT = 'generation_limit';
    public const TRIGGER_TOKEN_LIMIT = 'token_limit';
    public const TRIGGER_MEMORY_LIMIT = 'memory_limit';
    public const TRIGGER_RECURSION_DEPTH = 'recursion_depth';

    public function __construct(array $config = [])
    {
        $this->controllerId = uniqid('temporal_anchor_', true);
        $this->config = array_merge([
            'max_time_seconds' => 300,
            'max_generations' => 100,
            'max_tokens' => 1000000,
            'max_memory_mb' => 2048,
            'max_recursion_depth' => 10,
            'auto_emergency_stop' => true,
            'breakpoint_frequency' => 10,
        ], $config);
        $this->activeAnchors = [];
        $this->anchorHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getControllerId(): string
    {
        return $this->controllerId;
    }

    public function createAnchor(string $anchorId, array $context = []): array
    {
        Log::info("[TemporalAnchorControl] Creating temporal anchor", [
            'controller_id' => $this->controllerId,
            'anchor_id' => $anchorId,
        ]);

        $anchor = [
            'anchor_id' => $anchorId,
            'created_at' => Carbon::now()->toDateTimeString(),
            'start_time' => microtime(true),
            'start_generation' => 0,
            'start_tokens' => 0,
            'start_memory_mb' => memory_get_usage(true) / 1024 / 1024,
            'recursion_depth' => 0,
            'context' => $context,
            'checkpoints' => [],
            'status' => 'active',
        ];

        $this->activeAnchors[$anchorId] = $anchor;
        $this->updatedAt = Carbon::now();

        return $anchor;
    }

    public function checkAnchor(string $anchorId, int $generations = 0, int $tokens = 0, int $recursionDepth = 0): array
    {
        if (!isset($this->activeAnchors[$anchorId])) {
            return [
                'status' => 'error',
                'error' => 'Anchor not found',
            ];
        }

        $anchor = &$this->activeAnchors[$anchorId];
        $currentTime = microtime(true);
        $elapsedTime = $currentTime - $anchor['start_time'];
        $currentMemory = memory_get_usage(true) / 1024 / 1024;

        $checkResult = [
            'anchor_id' => $anchorId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'elapsed_time_seconds' => $elapsedTime,
            'generations' => $generations,
            'tokens' => $tokens,
            'memory_mb' => $currentMemory,
            'recursion_depth' => $recursionDepth,
            'limits_exceeded' => [],
            'status' => 'ok',
        ];

        if ($elapsedTime > $this->config['max_time_seconds']) {
            $checkResult['limits_exceeded'][] = self::TRIGGER_TIME_LIMIT;
        }

        if ($generations > $this->config['max_generations']) {
            $checkResult['limits_exceeded'][] = self::TRIGGER_GENERATION_LIMIT;
        }

        if ($tokens > $this->config['max_tokens']) {
            $checkResult['limits_exceeded'][] = self::TRIGGER_TOKEN_LIMIT;
        }

        if ($currentMemory > $this->config['max_memory_mb']) {
            $checkResult['limits_exceeded'][] = self::TRIGGER_MEMORY_LIMIT;
        }

        if ($recursionDepth > $this->config['max_recursion_depth']) {
            $checkResult['limits_exceeded'][] = self::TRIGGER_RECURSION_DEPTH;
        }

        if (!empty($checkResult['limits_exceeded'])) {
            $checkResult['status'] = 'limits_exceeded';
            
            if ($this->config['auto_emergency_stop']) {
                $this->emergencyStop($anchorId, $checkResult['limits_exceeded']);
                $checkResult['emergency_stop_triggered'] = true;
            }
        }

        if (count($anchor['checkpoints']) % $this->config['breakpoint_frequency'] === 0) {
            $this->createCheckpoint($anchorId, $checkResult);
        }

        $anchor['checkpoints'][] = $checkResult;
        $this->updatedAt = Carbon::now();

        return $checkResult;
    }

    protected function createCheckpoint(string $anchorId, array $checkResult): void
    {
        $checkpoint = [
            'checkpoint_id' => uniqid('checkpoint_', true),
            'anchor_id' => $anchorId,
            'checkpoint_data' => $checkResult,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[TemporalAnchorControl] Checkpoint created", [
            'anchor_id' => $anchorId,
            'checkpoint_id' => $checkpoint['checkpoint_id'],
        ]);
    }

    public function emergencyStop(string $anchorId, array $reasons = []): void
    {
        Log::critical("[TemporalAnchorControl] EMERGENCY STOP ACTIVATED", [
            'controller_id' => $this->controllerId,
            'anchor_id' => $anchorId,
            'reasons' => $reasons,
        ]);

        if (isset($this->activeAnchors[$anchorId])) {
            $this->activeAnchors[$anchorId]['status'] = 'emergency_stopped';
            $this->activeAnchors[$anchorId]['stopped_at'] = Carbon::now()->toDateTimeString();
            $this->activeAnchors[$anchorId]['stop_reasons'] = $reasons;

            $this->anchorHistory[] = $this->activeAnchors[$anchorId];
            unset($this->activeAnchors[$anchorId]);
        }

        $this->updatedAt = Carbon::now();
    }

    public function releaseAnchor(string $anchorId): array
    {
        if (!isset($this->activeAnchors[$anchorId])) {
            return [
                'status' => 'error',
                'error' => 'Anchor not found',
            ];
        }

        $anchor = $this->activeAnchors[$anchorId];
        $anchor['status'] = 'released';
        $anchor['released_at'] = Carbon::now()->toDateTimeString();
        $anchor['elapsed_time_seconds'] = microtime(true) - $anchor['start_time'];

        $this->anchorHistory[] = $anchor;
        unset($this->activeAnchors[$anchorId]);
        $this->updatedAt = Carbon::now();

        Log::info("[TemporalAnchorControl] Anchor released", [
            'anchor_id' => $anchorId,
            'elapsed_time' => $anchor['elapsed_time_seconds'],
        ]);

        return $anchor;
    }

    public function getActiveAnchors(): array
    {
        return $this->activeAnchors;
    }

    public function getAnchorHistory(): array
    {
        return $this->anchorHistory;
    }

    public function isSafe(string $anchorId, int $generations = 0, int $tokens = 0, int $recursionDepth = 0): bool
    {
        $check = $this->checkAnchor($anchorId, $generations, $tokens, $recursionDepth);
        return $check['status'] === 'ok';
    }

    public function toArray(): array
    {
        return [
            'controller_id' => $this->controllerId,
            'config' => $this->config,
            'active_anchors_count' => count($this->activeAnchors),
            'anchor_history_count' => count($this->anchorHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Temporal Anchor Control】\n";
        $text .= "Controller ID: {$this->controllerId}\n";
        $text .= "Max Time: {$this->config['max_time_seconds']}s\n";
        $text .= "Max Generations: {$this->config['max_generations']}\n";
        $text .= "Max Tokens: " . number_format($this->config['max_tokens']) . "\n";
        $text .= "Max Memory: {$this->config['max_memory_mb']}MB\n";
        $text .= "Max Recursion Depth: {$this->config['max_recursion_depth']}\n";
        $text .= "Auto Emergency Stop: " . ($this->config['auto_emergency_stop'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Active Anchors: " . count($this->activeAnchors) . "\n";
        $text .= "Anchor History: " . count($this->anchorHistory) . "\n";
        $text .= "⚠️  Purpose: Prevent cognitive explosion / recursion cascade\n";

        return $text;
    }
}

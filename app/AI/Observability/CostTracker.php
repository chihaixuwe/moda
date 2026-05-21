<?php

namespace App\AI\Observability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CostTracker
{
    public const MODEL_COSTS = [
        'gpt-4' => ['input' => 0.03, 'output' => 0.06],
        'gpt-4-turbo' => ['input' => 0.01, 'output' => 0.03],
        'gpt-3.5-turbo' => ['input' => 0.001, 'output' => 0.002],
        'claude-3-opus' => ['input' => 0.015, 'output' => 0.075],
        'claude-3-sonnet' => ['input' => 0.003, 'output' => 0.015],
        'deepseek-r1' => ['input' => 0.0005, 'output' => 0.001],
    ];
    
    protected string $prefix = 'ai_cost_tracking';
    protected int $retentionDays = 90;
    
    public function __construct()
    {
        Log::info('[CostTracker] Initialized');
    }
    
    public function recordUsage(
        string $model,
        int $inputTokens,
        int $outputTokens,
        string $operation,
        array $metadata = []
    ): float {
        $cost = $this->calculateCost($model, $inputTokens, $outputTokens);
        $timestamp = Carbon::now();
        $recordId = uniqid('cost_', true);
        
        $record = [
            'record_id' => $recordId,
            'model' => $model,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $inputTokens + $outputTokens,
            'cost_usd' => $cost,
            'operation' => $operation,
            'metadata' => $metadata,
            'timestamp' => $timestamp->toDateTimeString(),
            'hour_key' => $timestamp->format('Y-m-d-H'),
            'day_key' => $timestamp->format('Y-m-d'),
            'month_key' => $timestamp->format('Y-m'),
        ];
        
        $key = "{$this->prefix}:{$recordId}";
        Cache::put($key, $record, now()->addDays($this->retentionDays));
        
        $this->aggregateByHour($record);
        $this->aggregateByDay($record);
        $this->aggregateByMonth($record);
        $this->aggregateByModel($record);
        
        Log::debug('[CostTracker] Usage recorded', [
            'record_id' => $recordId,
            'model' => $model,
            'cost' => $cost,
        ]);
        
        return $cost;
    }
    
    public function calculateCost(string $model, int $inputTokens, int $outputTokens): float
    {
        $costs = self::MODEL_COSTS[$model] ?? ['input' => 0.001, 'output' => 0.002];
        
        $inputCost = ($inputTokens / 1000) * $costs['input'];
        $outputCost = ($outputTokens / 1000) * $costs['output'];
        
        return $inputCost + $outputCost;
    }
    
    protected function aggregateByHour(array $record): void
    {
        $key = "{$this->prefix}:hour:{$record['hour_key']}";
        $aggregate = Cache::get($key, [
            'total_cost' => 0,
            'total_tokens' => 0,
            'record_count' => 0,
            'by_model' => [],
        ]);
        
        $aggregate['total_cost'] += $record['cost_usd'];
        $aggregate['total_tokens'] += $record['total_tokens'];
        $aggregate['record_count']++;
        
        if (!isset($aggregate['by_model'][$record['model']])) {
            $aggregate['by_model'][$record['model']] = ['cost' => 0, 'tokens' => 0];
        }
        $aggregate['by_model'][$record['model']]['cost'] += $record['cost_usd'];
        $aggregate['by_model'][$record['model']]['tokens'] += $record['total_tokens'];
        
        Cache::put($key, $aggregate, now()->addDays(7));
    }
    
    protected function aggregateByDay(array $record): void
    {
        $key = "{$this->prefix}:day:{$record['day_key']}";
        $aggregate = Cache::get($key, [
            'total_cost' => 0,
            'total_tokens' => 0,
            'record_count' => 0,
            'by_model' => [],
        ]);
        
        $aggregate['total_cost'] += $record['cost_usd'];
        $aggregate['total_tokens'] += $record['total_tokens'];
        $aggregate['record_count']++;
        
        if (!isset($aggregate['by_model'][$record['model']])) {
            $aggregate['by_model'][$record['model']] = ['cost' => 0, 'tokens' => 0];
        }
        $aggregate['by_model'][$record['model']]['cost'] += $record['cost_usd'];
        $aggregate['by_model'][$record['model']]['tokens'] += $record['total_tokens'];
        
        Cache::put($key, $aggregate, now()->addDays(60));
    }
    
    protected function aggregateByMonth(array $record): void
    {
        $key = "{$this->prefix}:month:{$record['month_key']}";
        $aggregate = Cache::get($key, [
            'total_cost' => 0,
            'total_tokens' => 0,
            'record_count' => 0,
            'by_model' => [],
        ]);
        
        $aggregate['total_cost'] += $record['cost_usd'];
        $aggregate['total_tokens'] += $record['total_tokens'];
        $aggregate['record_count']++;
        
        if (!isset($aggregate['by_model'][$record['model']])) {
            $aggregate['by_model'][$record['model']] = ['cost' => 0, 'tokens' => 0];
        }
        $aggregate['by_model'][$record['model']]['cost'] += $record['cost_usd'];
        $aggregate['by_model'][$record['model']]['tokens'] += $record['total_tokens'];
        
        Cache::put($key, $aggregate, now()->addDays(365));
    }
    
    protected function aggregateByModel(array $record): void
    {
        $key = "{$this->prefix}:model:{$record['model']}:{$record['day_key']}";
        $aggregate = Cache::get($key, [
            'total_cost' => 0,
            'total_tokens' => 0,
            'record_count' => 0,
        ]);
        
        $aggregate['total_cost'] += $record['cost_usd'];
        $aggregate['total_tokens'] += $record['total_tokens'];
        $aggregate['record_count']++;
        
        Cache::put($key, $aggregate, now()->addDays(60));
    }
    
    public function getHourlyCost(?string $day = null): array
    {
        $day = $day ?? Carbon::now()->format('Y-m-d');
        $costs = [];
        
        for ($hour = 0; $hour < 24; $hour++) {
            $hourKey = sprintf('%s-%02d', $day, $hour);
            $key = "{$this->prefix}:hour:{$hourKey}";
            $costs[$hour] = Cache::get($key, [
                'total_cost' => 0,
                'total_tokens' => 0,
                'record_count' => 0,
            ]);
        }
        
        return $costs;
    }
    
    public function getDailyCost(?string $month = null): array
    {
        $month = $month ?? Carbon::now()->format('Y-m');
        $daysInMonth = Carbon::parse($month)->daysInMonth;
        $costs = [];
        
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dayKey = sprintf('%s-%02d', $month, $day);
            $key = "{$this->prefix}:day:{$dayKey}";
            $costs[$day] = Cache::get($key, [
                'total_cost' => 0,
                'total_tokens' => 0,
                'record_count' => 0,
            ]);
        }
        
        return $costs;
    }
    
    public function getMonthlyCost(?int $months = 12): array
    {
        $costs = [];
        $now = Carbon::now();
        
        for ($i = 0; $i < $months; $i++) {
            $monthKey = $now->copy()->subMonths($i)->format('Y-m');
            $key = "{$this->prefix}:month:{$monthKey}";
            $costs[$monthKey] = Cache::get($key, [
                'total_cost' => 0,
                'total_tokens' => 0,
                'record_count' => 0,
            ]);
        }
        
        return array_reverse($costs, true);
    }
    
    public function getModelCosts(string $model, ?string $day = null): array
    {
        $day = $day ?? Carbon::now()->format('Y-m-d');
        $key = "{$this->prefix}:model:{$model}:{$day}";
        
        return Cache::get($key, [
            'total_cost' => 0,
            'total_tokens' => 0,
            'record_count' => 0,
        ]);
    }
    
    public function getDashboard(): array
    {
        $today = Carbon::now()->format('Y-m-d');
        $thisMonth = Carbon::now()->format('Y-m');
        
        $todayKey = "{$this->prefix}:day:{$today}";
        $monthKey = "{$this->prefix}:month:{$thisMonth}";
        
        $todayCosts = Cache::get($todayKey, ['total_cost' => 0, 'total_tokens' => 0]);
        $monthCosts = Cache::get($monthKey, ['total_cost' => 0, 'total_tokens' => 0]);
        
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'today' => [
                'cost_usd' => $todayCosts['total_cost'],
                'tokens' => $todayCosts['total_tokens'],
            ],
            'this_month' => [
                'cost_usd' => $monthCosts['total_cost'],
                'tokens' => $monthCosts['total_tokens'],
            ],
            'hourly_today' => $this->getHourlyCost($today),
            'daily_this_month' => $this->getDailyCost($thisMonth),
            'model_costs' => $todayCosts['by_model'] ?? [],
        ];
    }
    
    public static function make(): self
    {
        return new self();
    }
}

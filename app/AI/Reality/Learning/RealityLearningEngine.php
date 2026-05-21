<?php

namespace App\AI\Reality\Learning;

use App\AI\Reality\Core\WorldState;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityLearningEngine
{
    protected string $engineId;
    protected array $config;
    protected array $experienceMemory;
    protected array $insights;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('reality_learning_', true);
        $this->config = array_merge([
            'memory_size' => 1000,
            'insight_threshold' => 0.5,
            'enable_learning' => true,
        ], $config);
        $this->experienceMemory = [];
        $this->insights = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function learn(WorldState $worldState): array
    {
        Log::info("[RealityLearningEngine] Starting learning", [
            'engine_id' => $this->engineId,
        ]);

        if (!$this->config['enable_learning']) {
            return [
                'engine_id' => $this->engineId,
                'learned_at' => Carbon::now()->toDateTimeString(),
                'status' => 'learning_disabled',
            ];
        }

        $experience = $this->extractExperience($worldState);
        $this->storeExperience($experience);
        $newInsights = $this->generateInsights();

        $learningResult = [
            'engine_id' => $this->engineId,
            'learned_at' => Carbon::now()->toDateTimeString(),
            'experience' => $experience,
            'new_insights' => $newInsights,
            'total_experiences' => count($this->experienceMemory),
            'total_insights' => count($this->insights),
        ];

        $this->updatedAt = Carbon::now();

        Log::info("[RealityLearningEngine] Learning complete", $learningResult);

        return $learningResult;
    }

    protected function extractExperience(WorldState $worldState): array
    {
        return [
            'experience_id' => uniqid('experience_', true),
            'extracted_at' => Carbon::now()->toDateTimeString(),
            'revenue' => $worldState->getRevenue(),
            'costs' => $worldState->getCosts(),
            'profit' => $worldState->getProfit(),
            'order_count' => count($worldState->getOrders()),
            'inventory_count' => count($worldState->getInventory()),
            'purchase_count' => count($worldState->getPurchases()),
        ];
    }

    protected function storeExperience(array $experience): void
    {
        $this->experienceMemory[] = $experience;

        if (count($this->experienceMemory) > $this->config['memory_size']) {
            array_shift($this->experienceMemory);
        }
    }

    protected function generateInsights(): array
    {
        $newInsights = [];

        if (count($this->experienceMemory) < 5) {
            return $newInsights;
        }

        $recentExperiences = array_slice($this->experienceMemory, -10);

        $profitTrend = $this->analyzeProfitTrend($recentExperiences);
        if ($profitTrend['confidence'] > $this->config['insight_threshold']) {
            $insight = [
                'insight_id' => uniqid('insight_', true),
                'type' => 'profit_trend',
                'confidence' => $profitTrend['confidence'],
                'description' => $profitTrend['description'],
                'generated_at' => Carbon::now()->toDateTimeString(),
            ];
            $this->insights[] = $insight;
            $newInsights[] = $insight;
        }

        $inventoryPattern = $this->analyzeInventoryPattern($recentExperiences);
        if ($inventoryPattern['confidence'] > $this->config['insight_threshold']) {
            $insight = [
                'insight_id' => uniqid('insight_', true),
                'type' => 'inventory_pattern',
                'confidence' => $inventoryPattern['confidence'],
                'description' => $inventoryPattern['description'],
                'generated_at' => Carbon::now()->toDateTimeString(),
            ];
            $this->insights[] = $insight;
            $newInsights[] = $insight;
        }

        return $newInsights;
    }

    protected function analyzeProfitTrend(array $experiences): array
    {
        if (count($experiences) < 3) {
            return [
                'confidence' => 0.0,
                'description' => 'Not enough data',
            ];
        }

        $profits = array_column($experiences, 'profit');
        $firstHalf = array_slice($profits, 0, floor(count($profits) / 2));
        $secondHalf = array_slice($profits, floor(count($profits) / 2));

        $avgFirst = array_sum($firstHalf) / count($firstHalf);
        $avgSecond = array_sum($secondHalf) / count($secondHalf);

        if ($avgSecond > $avgFirst * 1.1) {
            return [
                'confidence' => 0.7,
                'description' => 'Profit is trending upward',
            ];
        } elseif ($avgSecond < $avgFirst * 0.9) {
            return [
                'confidence' => 0.7,
                'description' => 'Profit is trending downward',
            ];
        }

        return [
            'confidence' => 0.5,
            'description' => 'Profit is stable',
        ];
    }

    protected function analyzeInventoryPattern(array $experiences): array
    {
        if (count($experiences) < 3) {
            return [
                'confidence' => 0.0,
                'description' => 'Not enough data',
            ];
        }

        $inventoryCounts = array_column($experiences, 'inventory_count');
        $avgInventory = array_sum($inventoryCounts) / count($inventoryCounts);

        if ($avgInventory > 40) {
            return [
                'confidence' => 0.6,
                'description' => 'High inventory levels detected',
            ];
        } elseif ($avgInventory < 15) {
            return [
                'confidence' => 0.6,
                'description' => 'Low inventory levels detected',
            ];
        }

        return [
            'confidence' => 0.4,
            'description' => 'Inventory levels are normal',
        ];
    }

    public function getExperienceMemory(): array
    {
        return $this->experienceMemory;
    }

    public function getInsights(): array
    {
        return $this->insights;
    }

    public function getLatestInsights(int $count = 5): array
    {
        return array_slice($this->insights, -$count);
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'experience_count' => count($this->experienceMemory),
            'insight_count' => count($this->insights),
            'latest_insights' => $this->getLatestInsights(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality Learning Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Total Experiences: " . count($this->experienceMemory) . "\n";
        $text .= "Total Insights: " . count($this->insights) . "\n";

        $latestInsights = $this->getLatestInsights(3);
        if (count($latestInsights) > 0) {
            $text .= "\nLatest Insights:\n";
            foreach ($latestInsights as $insight) {
                $text .= "  - [{$insight['type']}] {$insight['description']}\n";
            }
        }

        return $text;
    }
}

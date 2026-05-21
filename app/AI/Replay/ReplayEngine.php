<?php
namespace App\AI\Replay;

use App\AI\EventBus\RedisStreamConsumer;

class ReplayEngine
{
    protected array $streams = [
        'ai_runtime_events',
        'ai_agent_events',
        'ai_workflow_events',
        'ai_metrics_events',
    ];

    protected string $cursor = '0-0';

    public function __construct(string $startCursor = '0-0')
    {
        $this->cursor = $startCursor;
    }

    public function setCursor(string $id)
    {
        $this->cursor = $id;
    }

    public function getCursor(): string
    {
        return $this->cursor;
    }

    /**
     * Read next N frames across streams after current cursor (inclusive)
     * This does XRANGE per stream and merge-sort by id
     */
    public function nextFrames(int $count = 100): array
    {
        $frames = [];
        foreach ($this->streams as $s) {
            $entries = RedisStreamConsumer::xrange($s, $this->cursor, '+', $count);
            foreach ($entries as $e) {
                $frames[] = ReplayFrame::fromRedisEntry($e);
            }
        }
        // sort by event id (redis id sorts lexicographically by ms-seq)
        usort($frames, function ($a, $b) {
            return strcmp($a->event_id, $b->event_id);
        });
        // advance cursor to last returned
        if (!empty($frames)) {
            $last = end($frames);
            $this->cursor = $last->event_id;
        }
        return array_slice($frames, 0, $count);
    }

    public function previousFrames(int $count = 100): array
    {
        $frames = [];
        foreach ($this->streams as $s) {
            $entries = RedisStreamConsumer::xrange($s, '-', $this->cursor, $count);
            foreach ($entries as $e) {
                $frames[] = ReplayFrame::fromRedisEntry($e);
            }
        }
        usort($frames, function ($a, $b) {
            return strcmp($a->event_id, $b->event_id);
        });
        return array_slice($frames, 0, $count);
    }

    public function seekToTimestamp(string $workflowId, int $timestamp)
    {
        // convert timestamp ms to redis id approx
        $startId = ((int)$timestamp) . '-0';
        $frames = [];
        foreach ($this->streams as $s) {
            $entries = RedisStreamConsumer::xrange($s, $startId, '+', 1000);
            foreach ($entries as $e) {
                $frame = ReplayFrame::fromRedisEntry($e);
                if ($frame->workflow_id === $workflowId) $frames[] = $frame;
            }
        }
        usort($frames, fn($a,$b) => strcmp($a->event_id, $b->event_id));
        $cursor = $frames[0]->event_id ?? $startId;
        $this->cursor = $cursor;
        $frame = $frames[0] ?? null;
        return ['cursor' => $cursor, 'frame' => $frame ? $frame->toArray() : null];
    }

    public function getFramesForWorkflow(string $workflowId, string $startId = '-', int $count = 100)
    {
        $frames = [];
        foreach ($this->streams as $s) {
            $entries = RedisStreamConsumer::xrange($s, $startId, '+', $count);
            foreach ($entries as $e) {
                $frame = ReplayFrame::fromRedisEntry($e);
                if ($frame->workflow_id === $workflowId) $frames[] = $frame;
            }
        }
        usort($frames, fn($a,$b) => strcmp($a->event_id, $b->event_id));
        return array_map(fn($f) => $f->toArray(), $frames);
    }
}
<?php

namespace App\AI\Replay;

use App\AI\Simulation\AISimulationEngine;
use App\AI\Simulation\EventScenarioFactory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ReplayEngine
{
    protected string $replayId;
    protected ProductionDataLoader $loader;
    protected EventRebuilder $rebuilder;
    protected AISimulationEngine $simulationEngine;
    protected DecisionComparator $comparator;
    protected KPIAnalyzer $kpiAnalyzer;
    protected ReplayReportGenerator $reportGenerator;
    protected Collection $aiResults;
    protected Collection $humanResults;
    protected ?Carbon $startedAt = null;
    protected ?Carbon $endedAt = null;
    protected array $metadata;

    public function __construct(
        ProductionDataLoader $loader,
        EventRebuilder $rebuilder,
        AISimulationEngine $simulationEngine,
        DecisionComparator $comparator,
        KPIAnalyzer $kpiAnalyzer,
        ReplayReportGenerator $reportGenerator
    ) {
        $this->replayId = uniqid('replay_', true);
        $this->loader = $loader;
        $this->rebuilder = $rebuilder;
        $this->simulationEngine = $simulationEngine;
        $this->comparator = $comparator;
        $this->kpiAnalyzer = $kpiAnalyzer;
        $this->reportGenerator = $reportGenerator;
        $this->aiResults = new Collection();
        $this->humanResults = new Collection();
        $this->metadata = [];
    }

    public static function make(): self
    {
        $loader = ProductionDataLoader::make();
        $rebuilder = EventRebuilder::make($loader);
        $simulationEngine = AISimulationEngine::make();
        $comparator = DecisionComparator::make();
        $kpiAnalyzer = KPIAnalyzer::make();
        $reportGenerator = ReplayReportGenerator::make();

        return new self($loader, $rebuilder, $simulationEngine, $comparator, $kpiAnalyzer, $reportGenerator);
    }

    public function getReplayId(): string
    {
        return $this->replayId;
    }

    public function getLoader(): ProductionDataLoader
    {
        return $this->loader;
    }

    public function getRebuilder(): EventRebuilder
    {
        return $this->rebuilder;
    }

    public function getSimulationEngine(): AISimulationEngine
    {
        return $this->simulationEngine;
    }

    public function getComparator(): DecisionComparator
    {
        return $this->comparator;
    }

    public function getKpiAnalyzer(): KPIAnalyzer
    {
        return $this->kpiAnalyzer;
    }

    public function getReportGenerator(): ReplayReportGenerator
    {
        return $this->reportGenerator;
    }

    public function getAiResults(): Collection
    {
        return $this->aiResults;
    }

    public function getHumanResults(): Collection
    {
        return $this->humanResults;
    }

    public function getStartedAt(): ?Carbon
    {
        return $this->startedAt;
    }

    public function getEndedAt(): ?Carbon
    {
        return $this->endedAt;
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

    public function addMetadata(string $key, $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function run(?Carbon $startDate = null, ?Carbon $endDate = null, bool $dryRun = true): array
    {
        $this->startedAt = Carbon::now();
        $this->aiResults = new Collection();
        $this->humanResults = new Collection();

        Log::info("[ReplayEngine] Starting replay", [
            'replay_id' => $this->replayId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'dry_run' => $dryRun,
        ]);

        try {
            if ($startDate) {
                $this->loader->setStartDate($startDate);
            }
            if ($endDate) {
                $this->loader->setEndDate($endDate);
            }

            $this->loader->loadAll();
            $this->rebuilder->rebuild();

            $this->executeReplay($dryRun);

            $comparison = $this->comparator->compare($this->aiResults, $this->humanResults);
            $kpi = $this->kpiAnalyzer->analyze($this->aiResults, $this->humanResults);

            $this->endedAt = Carbon::now();

            $result = [
                'replay_id' => $this->replayId,
                'started_at' => $this->startedAt->toDateTimeString(),
                'ended_at' => $this->endedAt->toDateTimeString(),
                'duration_seconds' => $this->startedAt->floatDiffInSeconds($this->endedAt),
                'data_loader' => $this->loader->toArray(),
                'event_rebuilder' => $this->rebuilder->toArray(),
                'ai_results_count' => $this->aiResults->count(),
                'human_results_count' => $this->humanResults->count(),
                'comparison' => $comparison,
                'kpi' => $kpi,
                'ai_results' => $this->aiResults->toArray(),
                'human_results' => $this->humanResults->toArray(),
                'metadata' => $this->metadata,
                'dry_run' => $dryRun,
            ];

            Log::info("[ReplayEngine] Replay complete", [
                'replay_id' => $this->replayId,
                'winner' => $comparison['winner'] ?? 'unknown',
                'ai_advantage' => $comparison['ai_advantage'] ?? 0,
            ]);

            return $result;

        } catch (\Throwable $e) {
            $this->endedAt = Carbon::now();
            $this->metadata['error'] = $e->getMessage();

            Log::error("[ReplayEngine] Replay failed", [
                'replay_id' => $this->replayId,
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    protected function executeReplay(bool $dryRun): void
    {
        $events = $this->rebuilder->getAIEvents();

        Log::info("[ReplayEngine] Executing replay events", [
            'event_count' => $events->count(),
        ]);

        foreach ($events as $index => $event) {
            $eventType = $event['event_type'] ?? 'unknown';
            $eventData = $event['data'] ?? [];

            Log::info("[ReplayEngine] Processing event", [
                'index' => $index,
                'event_type' => $eventType,
            ]);

            $humanResult = $this->extractHumanResult($event);

            $scenario = EventScenarioFactory::make($eventType, $eventData);
            $runner = $this->simulationEngine->runScenario($scenario, $dryRun);

            $aiResult = [
                'event_index' => $index,
                'event_type' => $eventType,
                'scenario' => $scenario,
                'runner_result' => $runner->toArray(),
                'is_success' => $runner->isSuccess(),
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];

            $this->aiResults->push($aiResult);
            $this->humanResults->push($humanResult);
        }
    }

    protected function extractHumanResult(array $event): array
    {
        $eventType = $event['event_type'] ?? 'unknown';
        $timestamp = $event['timestamp'] ?? Carbon::now()->toDateTimeString();

        $humanResult = [
            'event_type' => $eventType,
            'timestamp' => $timestamp,
            'decision_maker' => 'human',
        ];

        switch ($eventType) {
            case 'stock_low':
                foreach ($this->loader->getPurchaseRecords() as $record) {
                    if (($record['product_id'] ?? null) === ($event['data']['product_id'] ?? null)) {
                        $humanResult = array_merge($humanResult, [
                            'quantity' => $record['quantity'] ?? 0,
                            'unit_cost' => $record['unit_cost'] ?? 0,
                            'total_cost' => $record['total_cost'] ?? 0,
                            'decision_maker' => $record['decision_maker'] ?? 'human',
                        ]);
                        break;
                    }
                }
                break;

            case 'sales_spike':
                $humanResult = array_merge($humanResult, [
                    'response' => 'increase_inventory',
                    'risk_level' => 'high',
                ]);
                break;

            case 'cashflow_risk':
                $humanResult = array_merge($humanResult, [
                    'response' => 'reduce_purchase',
                    'risk_level' => 'critical',
                ]);
                break;

            case 'hot_product_detected':
                $humanResult = array_merge($humanResult, [
                    'response' => 'increase_price_and_inventory',
                    'risk_level' => 'medium',
                ]);
                break;
        }

        return $humanResult;
    }

    public function generateReport(array $result): string
    {
        return $this->reportGenerator->generate($result);
    }

    public function toArray(): array
    {
        return [
            'replay_id' => $this->replayId,
            'started_at' => $this->startedAt?->toDateTimeString(),
            'ended_at' => $this->endedAt?->toDateTimeString(),
            'ai_results_count' => $this->aiResults->count(),
            'human_results_count' => $this->humanResults->count(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Replay Engine】\n";
        $text .= "回放 ID: {$this->replayId}\n";

        if ($this->startedAt) {
            $text .= "开始时间: {$this->startedAt->toDateTimeString()}\n";
        }
        if ($this->endedAt) {
            $text .= "结束时间: {$this->endedAt->toDateTimeString()}\n";
        }

        $text .= "AI 结果数: {$this->aiResults->count()}\n";
        $text .= "人类结果数: {$this->humanResults->count()}\n";

        return $text;
    }
}

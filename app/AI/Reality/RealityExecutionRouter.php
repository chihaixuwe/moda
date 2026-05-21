<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\AI\MetaCivilization\Reality\RealityExecutionKernel;

class RealityExecutionRouter
{
    protected string $routerId;
    protected array $config;
    protected array $routes;
    protected array $executionHistory;
    protected MacroSignalIngestor $macroIngestor;
    protected TrendRadarIngestor $trendRadar;
    protected ScraperMeshController $scraperMesh;
    protected SignalNoiseFilter $noiseFilter;
    protected RealityExecutionKernel $executionKernel;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ROUTE_MACRO_SIGNAL = 'macro_signal';
    public const ROUTE_TREND_RADAR = 'trend_radar';
    public const ROUTE_SCRAPER = 'scraper';
    public const ROUTE_EXECUTION = 'execution';
    public const ROUTE_FILTER = 'filter';

    public const TRIGGER_DATA_OBSOLETE = 'data_obsolete';
    public const TRIGGER_TREND_ALERT = 'trend_alert';
    public const TRIGGER_PRICE_ALERT = 'price_alert';
    public const TRIGGER_DECISION_REQUEST = 'decision_request';

    public function __construct(array $config = [])
    {
        $this->routerId = uniqid('reality_router_', true);
        $this->config = array_merge([
            'response_timeout' => 2,
            'auto_route' => true,
            'enable_mock' => true,
        ], $config);
        
        $this->routes = [
            self::TRIGGER_DATA_OBSOLETE => self::ROUTE_MACRO_SIGNAL,
            self::TRIGGER_TREND_ALERT => self::ROUTE_TREND_RADAR,
            self::TRIGGER_PRICE_ALERT => self::ROUTE_MACRO_SIGNAL,
            self::TRIGGER_DECISION_REQUEST => self::ROUTE_EXECUTION,
        ];
        
        $this->executionHistory = [];
        $this->macroIngestor = MacroSignalIngestor::make();
        $this->trendRadar = TrendRadarIngestor::make();
        $this->scraperMesh = ScraperMeshController::make();
        $this->noiseFilter = SignalNoiseFilter::make();
        $this->executionKernel = RealityExecutionKernel::make();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getRouterId(): string
    {
        return $this->routerId;
    }

    public function routeRequest(string $trigger, array $context = []): array
    {
        Log::info("[RealityExecutionRouter] Routing request", [
            'router_id' => $this->routerId,
            'trigger' => $trigger,
        ]);

        $execution = [
            'execution_id' => uniqid('route_exec_', true),
            'trigger' => $trigger,
            'context' => $context,
            'started_at' => Carbon::now()->toDateTimeString(),
            'route' => $this->routes[$trigger] ?? 'unknown',
        ];

        $result = match ($execution['route']) {
            self::ROUTE_MACRO_SIGNAL => $this->handleMacroSignal($context),
            self::ROUTE_TREND_RADAR => $this->handleTrendRadar($context),
            self::ROUTE_SCRAPER => $this->handleScraper($context),
            self::ROUTE_EXECUTION => $this->handleExecution($context),
            self::ROUTE_FILTER => $this->handleFilter($context),
            default => $this->handleUnknown($context),
        };

        $execution['result'] = $result;
        $execution['completed_at'] = Carbon::now()->toDateTimeString();
        $execution['duration_ms'] = (Carbon::parse($execution['completed_at'])->diffInMilliseconds(Carbon::parse($execution['started_at'])));
        
        $this->executionHistory[] = $execution;
        $this->updatedAt = Carbon::now();

        return $execution;
    }

    protected function handleMacroSignal(array $context): array
    {
        Log::info("[RealityExecutionRouter] Handling macro signal route", [
            'router_id' => $this->routerId,
        ]);

        $signalType = $context['signal_type'] ?? null;

        if ($signalType) {
            $result = $this->macroIngestor->fetchSignal($signalType);
        } else {
            $result = $this->macroIngestor->fetchAllSignals();
        }

        return [
            'source' => 'macro_signal_ingestor',
            'data' => $result,
            'freshness' => 'fresh',
        ];
    }

    protected function handleTrendRadar(array $context): array
    {
        Log::info("[RealityExecutionRouter] Handling trend radar route", [
            'router_id' => $this->routerId,
        ]);

        $trendType = $context['trend_type'] ?? null;

        if ($trendType === 'colors') {
            $result = $this->trendRadar->getColorTrends(10);
        } elseif ($trendType === 'fabrics') {
            $result = $this->trendRadar->getFabricTrends(10);
        } elseif ($trendType === 'styles') {
            $result = $this->trendRadar->getStyleTrends(10);
        } else {
            $result = $this->trendRadar->fetchAllTrends();
        }

        return [
            'source' => 'trend_radar_ingestor',
            'data' => $result,
            'freshness' => 'fresh',
        ];
    }

    protected function handleScraper(array $context): array
    {
        Log::info("[RealityExecutionRouter] Handling scraper route", [
            'router_id' => $this->routerId,
        ]);

        $scraperId = $context['scraper_id'] ?? null;

        if ($scraperId) {
            $job = $this->scraperMesh->queueScrapeJob($scraperId);
            if (isset($job['job_id'])) {
                $result = $this->scraperMesh->executeJob($job['job_id']);
            } else {
                $result = $job;
            }
        } else {
            $result = $this->scraperMesh->scrapeAll();
        }

        return [
            'source' => 'scraper_mesh_controller',
            'data' => $result,
            'freshness' => 'fresh',
        ];
    }

    protected function handleExecution(array $context): array
    {
        Log::info("[RealityExecutionRouter] Handling execution route", [
            'router_id' => $this->routerId,
        ]);

        $command = $context['command'] ?? null;
        $system = $context['system'] ?? RealityExecutionKernel::SYSTEM_ERP;
        $payload = $context['payload'] ?? [];

        if ($command) {
            $queued = $this->executionKernel->queueCommand($system, $command, $payload);
            $result = $this->executionKernel->executeCommand($queued['command_id']);
        } else {
            $result = [
                'status' => 'idle',
                'queue' => $this->executionKernel->getCommandQueue(),
                'history' => $this->executionKernel->getExecutionHistory(),
            ];
        }

        return [
            'source' => 'reality_execution_kernel',
            'data' => $result,
        ];
    }

    protected function handleFilter(array $context): array
    {
        Log::info("[RealityExecutionRouter] Handling filter route", [
            'router_id' => $this->routerId,
        ]);

        $signal = $context['signal'] ?? null;
        $type = $context['type'] ?? SignalNoiseFilter::SIGNAL_TYPE_NEWS;

        if ($signal) {
            $result = $this->noiseFilter->ingestAndFilter($signal, $type);
        } else {
            $result = $this->noiseFilter->filterAll();
        }

        return [
            'source' => 'signal_noise_filter',
            'data' => $result,
        ];
    }

    protected function handleUnknown(array $context): array
    {
        return [
            'source' => 'reality_router',
            'error' => 'Unknown route',
            'context' => $context,
        ];
    }

    public function getDataObsoleteRefresh(): array
    {
        return $this->routeRequest(self::TRIGGER_DATA_OBSOLETE);
    }

    public function getTrendAlert(): array
    {
        return $this->routeRequest(self::TRIGGER_TREND_ALERT);
    }

    public function getPriceAlert(): array
    {
        return $this->routeRequest(self::TRIGGER_PRICE_ALERT);
    }

    public function executeCommand(string $system, string $command, array $payload = []): array
    {
        return $this->routeRequest(self::TRIGGER_DECISION_REQUEST, [
            'system' => $system,
            'command' => $command,
            'payload' => $payload,
        ]);
    }

    public function getMacroIngestor(): MacroSignalIngestor
    {
        return $this->macroIngestor;
    }

    public function getTrendRadar(): TrendRadarIngestor
    {
        return $this->trendRadar;
    }

    public function getScraperMesh(): ScraperMeshController
    {
        return $this->scraperMesh;
    }

    public function getNoiseFilter(): SignalNoiseFilter
    {
        return $this->noiseFilter;
    }

    public function getExecutionKernel(): RealityExecutionKernel
    {
        return $this->executionKernel;
    }

    public function getExecutionHistory(): array
    {
        return $this->executionHistory;
    }

    public function toArray(): array
    {
        return [
            'router_id' => $this->routerId,
            'config' => $this->config,
            'routes' => $this->routes,
            'execution_count' => count($this->executionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality Execution Router】\n";
        $text .= "Router ID: {$this->routerId}\n";
        $text .= "Response Timeout: {$this->config['response_timeout']}s\n";
        $text .= "Auto-Route: " . ($this->config['auto_route'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Routes:\n";
        foreach ($this->routes as $trigger => $route) {
            $text .= "  - {$trigger} → {$route}\n";
        }
        $text .= "Execution Count: " . count($this->executionHistory) . "\n";
        $text .= "🌐 Purpose: Function calling mechanism - intercepts signals, triggers APIs/scrapers, returns data in 2s\n";

        return $text;
    }
}

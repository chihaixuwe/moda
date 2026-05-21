<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SignalNoiseFilter
{
    protected string $filterId;
    protected array $config;
    protected array $rawSignals;
    protected array $filteredSignals;
    protected array $filterHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const SIGNAL_TYPE_PRICE = 'price';
    public const SIGNAL_TYPE_TARIFF = 'tariff';
    public const SIGNAL_TYPE_TREND = 'trend';
    public const SIGNAL_TYPE_NEWS = 'news';
    public const SIGNAL_TYPE_MARKET = 'market';

    public const ACTION_PRICE_INCREASE = 'price_increase';
    public const ACTION_PRICE_DECREASE = 'price_decrease';
    public const ACTION_PORT_CLOSED = 'port_closed';
    public const ACTION_PORT_OPEN = 'port_open';
    public const ACTION_QUOTA_LIMIT = 'quota_limit';
    public const ACTION_CARBON_TAX_CHANGE = 'carbon_tax_change';
    public const ACTION_TARIFF_CHANGE = 'tariff_change';

    public function __construct(array $config = [])
    {
        $this->filterId = uniqid('signal_noise_filter_', true);
        $this->config = array_merge([
            'confidence_threshold' => 0.7,
            'relevance_threshold' => 0.6,
            'enable_embedding' => false,
            'enable_mock' => true,
        ], $config);
        $this->rawSignals = [];
        $this->filteredSignals = [];
        $this->filterHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getFilterId(): string
    {
        return $this->filterId;
    }

    public function ingestSignal(array $signal, string $type = self::SIGNAL_TYPE_NEWS): array
    {
        Log::info("[SignalNoiseFilter] Ingesting signal", [
            'filter_id' => $this->filterId,
            'type' => $type,
        ]);

        $rawSignal = [
            'signal_id' => uniqid('raw_signal_', true),
            'type' => $type,
            'signal' => $signal,
            'ingested_at' => Carbon::now()->toDateTimeString(),
            'source' => $signal['source'] ?? 'unknown',
        ];

        $this->rawSignals[] = $rawSignal;
        $this->updatedAt = Carbon::now();

        return $rawSignal;
    }

    public function filterSignal(array $rawSignal): array
    {
        Log::info("[SignalNoiseFilter] Filtering signal", [
            'filter_id' => $this->filterId,
            'signal_id' => $rawSignal['signal_id'],
        ]);

        $filterResult = [
            'filter_id' => uniqid('filter_result_', true),
            'raw_signal_id' => $rawSignal['signal_id'],
            'type' => $rawSignal['type'],
            'filtered_at' => Carbon::now()->toDateTimeString(),
        ];

        if ($this->config['enable_mock']) {
            $filterResult = array_merge($filterResult, $this->filterMockSignal($rawSignal));
        } else {
            $filterResult = array_merge($filterResult, $this->filterWithEmbedding($rawSignal));
        }

        if ($filterResult['kept']) {
            $this->filteredSignals[] = $filterResult;
        }

        $this->filterHistory[] = $filterResult;
        $this->updatedAt = Carbon::now();

        return $filterResult;
    }

    protected function filterMockSignal(array $rawSignal): array
    {
        $signal = $rawSignal['signal'];
        $text = $signal['content'] ?? '';

        $keywords = [
            'price' => ['涨价', '降价', '上涨', '下跌', '飙升', '暴跌', 'increase', 'decrease', 'rise', 'fall', 'surge', 'plunge'],
            'port' => ['封关', '开航', '关闭', '开放', 'closed', 'open', 'port', 'customs'],
            'quota' => ['配额', '限制', 'quota', 'limit', 'restriction'],
            'carbon' => ['碳关税', 'carbon', 'tax', 'cbam'],
            'tariff' => ['关税', 'tariff', 'duty', 'teu'],
        ];

        $detectedActions = [];
        $confidence = 0.5;
        $relevance = 0.5;

        foreach ($keywords as $category => $words) {
            foreach ($words as $word) {
                if (stripos($text, $word) !== false) {
                    $confidence += 0.1;
                    $relevance += 0.15;

                    switch ($category) {
                        case 'price':
                            if (stripos($text, '涨') !== false || stripos($text, 'increase') !== false || stripos($text, 'rise') !== false || stripos($text, 'surge') !== false) {
                                $detectedActions[] = self::ACTION_PRICE_INCREASE;
                            }
                            if (stripos($text, '跌') !== false || stripos($text, 'decrease') !== false || stripos($text, 'fall') !== false || stripos($text, 'plunge') !== false) {
                                $detectedActions[] = self::ACTION_PRICE_DECREASE;
                            }
                            break;
                        case 'port':
                            if (stripos($text, '封') !== false || stripos($text, 'closed') !== false) {
                                $detectedActions[] = self::ACTION_PORT_CLOSED;
                            }
                            if (stripos($text, '开') !== false || stripos($text, 'open') !== false) {
                                $detectedActions[] = self::ACTION_PORT_OPEN;
                            }
                            break;
                        case 'quota':
                            $detectedActions[] = self::ACTION_QUOTA_LIMIT;
                            break;
                        case 'carbon':
                            $detectedActions[] = self::ACTION_CARBON_TAX_CHANGE;
                            break;
                        case 'tariff':
                            $detectedActions[] = self::ACTION_TARIFF_CHANGE;
                            break;
                    }
                }
            }
        }

        $detectedActions = array_unique($detectedActions);
        $confidence = min(0.95, max(0.3, $confidence));
        $relevance = min(0.95, max(0.3, $relevance));

        $kept = $confidence >= $this->config['confidence_threshold'] && $relevance >= $this->config['relevance_threshold'];

        return [
            'kept' => $kept,
            'confidence' => $confidence,
            'relevance' => $relevance,
            'detected_actions' => $detectedActions,
            'extracted_data' => [
                'type' => $rawSignal['type'],
                'actions' => $detectedActions,
                'source' => $rawSignal['source'] ?? 'unknown',
                'timestamp' => $rawSignal['ingested_at'],
            ],
            'reason' => $kept ? 'Passed confidence and relevance thresholds' : 'Failed confidence or relevance threshold',
        ];
    }

    protected function filterWithEmbedding(array $rawSignal): array
    {
        return $this->filterMockSignal($rawSignal);
    }

    public function filterAll(): array
    {
        $results = [];

        foreach ($this->rawSignals as $signal) {
            $alreadyFiltered = in_array($signal['signal_id'], array_column($this->filterHistory, 'raw_signal_id'));
            if (!$alreadyFiltered) {
                $results[] = $this->filterSignal($signal);
            }
        }

        return $results;
    }

    public function ingestAndFilter(array $signal, string $type = self::SIGNAL_TYPE_NEWS): array
    {
        $raw = $this->ingestSignal($signal, $type);
        return $this->filterSignal($raw);
    }

    public function getFilteredSignals(): array
    {
        return $this->filteredSignals;
    }

    public function getSignalsByAction(string $action): array
    {
        return array_filter($this->filteredSignals, function($s) use ($action) {
            return in_array($action, $s['detected_actions'] ?? []);
        });
    }

    public function getFilterHistory(): array
    {
        return $this->filterHistory;
    }

    public function toArray(): array
    {
        return [
            'filter_id' => $this->filterId,
            'config' => $this->config,
            'raw_count' => count($this->rawSignals),
            'filtered_count' => count($this->filteredSignals),
            'history_count' => count($this->filterHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Signal Noise Filter】\n";
        $text .= "Filter ID: {$this->filterId}\n";
        $text .= "Confidence Threshold: " . number_format($this->config['confidence_threshold'] * 100, 1) . "%\n";
        $text .= "Relevance Threshold: " . number_format($this->config['relevance_threshold'] * 100, 1) . "%\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Raw Signals: " . count($this->rawSignals) . "\n";
        $text .= "Filtered Signals: " . count($this->filteredSignals) . "\n";
        $text .= "Filter History: " . count($this->filterHistory) . "\n";
        $text .= "🌐 Purpose: Noise filter - extracts only core vectors (price up/down, port closed/open, quota limit) from thousands of words of news\n";

        return $text;
    }
}

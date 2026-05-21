<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MacroSignalIngestor
{
    protected string $ingestorId;
    protected array $config;
    protected array $signals;
    protected array $fetchHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const SIGNAL_COMMODITY_COTTON = 'commodity_cotton';
    public const SIGNAL_COMMODITY_POLYESTER = 'commodity_polyester';
    public const SIGNAL_COMMODITY_FIBER = 'commodity_fiber';
    public const SIGNAL_EXCHANGE_EUR_CNY = 'exchange_eur_cny';
    public const SIGNAL_EXCHANGE_USD_CNY = 'exchange_usd_cny';
    public const SIGNAL_BDI_INDEX = 'bdi_index';
    public const SIGNAL_OIL_PRICE = 'oil_price';

    public function __construct(array $config = [])
    {
        $this->ingestorId = uniqid('macro_ingestor_', true);
        $this->config = array_merge([
            'fetch_interval' => 3600,
            'timeout' => 30,
            'retry_attempts' => 3,
            'enable_mock' => true,
        ], $config);
        $this->signals = [
            self::SIGNAL_COMMODITY_COTTON => null,
            self::SIGNAL_COMMODITY_POLYESTER => null,
            self::SIGNAL_COMMODITY_FIBER => null,
            self::SIGNAL_EXCHANGE_EUR_CNY => null,
            self::SIGNAL_EXCHANGE_USD_CNY => null,
            self::SIGNAL_BDI_INDEX => null,
            self::SIGNAL_OIL_PRICE => null,
        ];
        $this->fetchHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getIngestorId(): string
    {
        return $this->ingestorId;
    }

    public function fetchAllSignals(): array
    {
        Log::info("[MacroSignalIngestor] Fetching all macro signals", [
            'ingestor_id' => $this->ingestorId,
        ]);

        $result = [
            'fetch_id' => uniqid('fetch_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
            'signals' => [],
            'success_count' => 0,
            'failure_count' => 0,
        ];

        $signalTypes = [
            self::SIGNAL_COMMODITY_COTTON,
            self::SIGNAL_COMMODITY_POLYESTER,
            self::SIGNAL_COMMODITY_FIBER,
            self::SIGNAL_EXCHANGE_EUR_CNY,
            self::SIGNAL_EXCHANGE_USD_CNY,
            self::SIGNAL_BDI_INDEX,
            self::SIGNAL_OIL_PRICE,
        ];

        foreach ($signalTypes as $signalType) {
            $fetchResult = $this->fetchSignal($signalType);
            $result['signals'][$signalType] = $fetchResult;

            if ($fetchResult['success']) {
                $result['success_count']++;
                $this->signals[$signalType] = $fetchResult['data'];
            } else {
                $result['failure_count']++;
            }
        }

        $result['completed_at'] = Carbon::now()->toDateTimeString();
        $this->fetchHistory[] = $result;
        $this->updatedAt = Carbon::now();

        return $result;
    }

    public function fetchSignal(string $signalType): array
    {
        Log::info("[MacroSignalIngestor] Fetching signal", [
            'ingestor_id' => $this->ingestorId,
            'signal_type' => $signalType,
        ]);

        if ($this->config['enable_mock']) {
            return $this->fetchMockSignal($signalType);
        }

        $result = [
            'signal_type' => $signalType,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'success' => false,
            'data' => null,
            'error' => null,
            'source' => 'api',
        ];

        try {
            $url = $this->getApiUrl($signalType);
            $response = Http::timeout($this->config['timeout'])
                ->retry($this->config['retry_attempts'])
                ->get($url);

            if ($response->successful()) {
                $result['success'] = true;
                $result['data'] = $this->parseApiResponse($signalType, $response->json());
            } else {
                $result['error'] = "API returned status code: {$response->status()}";
            }
        } catch (\Exception $e) {
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    protected function fetchMockSignal(string $signalType): array
    {
        $baseValues = [
            self::SIGNAL_COMMODITY_COTTON => 85.5 + mt_rand(-50, 50) / 10,
            self::SIGNAL_COMMODITY_POLYESTER => 780 + mt_rand(-30, 30),
            self::SIGNAL_COMMODITY_FIBER => 1.25 + mt_rand(-10, 10) / 100,
            self::SIGNAL_EXCHANGE_EUR_CNY => 7.75 + mt_rand(-30, 30) / 100,
            self::SIGNAL_EXCHANGE_USD_CNY => 7.12 + mt_rand(-20, 20) / 100,
            self::SIGNAL_BDI_INDEX => 1250 + mt_rand(-150, 150),
            self::SIGNAL_OIL_PRICE => 75.5 + mt_rand(-50, 50) / 10,
        ];

        $value = $baseValues[$signalType] ?? 0;

        return [
            'signal_type' => $signalType,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'success' => true,
            'data' => [
                'value' => $value,
                'change_24h' => (mt_rand(-20, 20) / 100),
                'change_7d' => (mt_rand(-50, 50) / 100),
                'unit' => $this->getUnit($signalType),
                'source' => 'mock_data',
            ],
            'source' => 'mock',
        ];
    }

    protected function getApiUrl(string $signalType): string
    {
        $urls = [
            self::SIGNAL_COMMODITY_COTTON => 'https://api.example.com/commodities/cotton',
            self::SIGNAL_COMMODITY_POLYESTER => 'https://api.example.com/commodities/polyester',
            self::SIGNAL_COMMODITY_FIBER => 'https://api.example.com/commodities/fiber',
            self::SIGNAL_EXCHANGE_EUR_CNY => 'https://api.example.com/exchange/eur-cny',
            self::SIGNAL_EXCHANGE_USD_CNY => 'https://api.example.com/exchange/usd-cny',
            self::SIGNAL_BDI_INDEX => 'https://api.example.com/shipping/bdi',
            self::SIGNAL_OIL_PRICE => 'https://api.example.com/energy/oil',
        ];

        return $urls[$signalType] ?? '';
    }

    protected function getUnit(string $signalType): string
    {
        $units = [
            self::SIGNAL_COMMODITY_COTTON => 'USD/lb',
            self::SIGNAL_COMMODITY_POLYESTER => 'USD/ton',
            self::SIGNAL_COMMODITY_FIBER => 'USD/kg',
            self::SIGNAL_EXCHANGE_EUR_CNY => 'CNY',
            self::SIGNAL_EXCHANGE_USD_CNY => 'CNY',
            self::SIGNAL_BDI_INDEX => 'points',
            self::SIGNAL_OIL_PRICE => 'USD/barrel',
        ];

        return $units[$signalType] ?? '';
    }

    protected function parseApiResponse(string $signalType, array $response): array
    {
        return [
            'value' => $response['value'] ?? 0,
            'change_24h' => $response['change_24h'] ?? 0,
            'change_7d' => $response['change_7d'] ?? 0,
            'unit' => $this->getUnit($signalType),
            'source' => 'api',
        ];
    }

    public function getSignal(string $signalType): ?array
    {
        return $this->signals[$signalType] ?? null;
    }

    public function getAllSignals(): array
    {
        return $this->signals;
    }

    public function getLatestValues(): array
    {
        $values = [];
        foreach ($this->signals as $type => $signal) {
            if ($signal) {
                $values[$type] = $signal['value'] ?? null;
            }
        }
        return $values;
    }

    public function getFetchHistory(): array
    {
        return $this->fetchHistory;
    }

    public function toArray(): array
    {
        return [
            'ingestor_id' => $this->ingestorId,
            'config' => $this->config,
            'signals' => $this->signals,
            'fetch_history_count' => count($this->fetchHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Macro Signal Ingestor】\n";
        $text .= "Ingestor ID: {$this->ingestorId}\n";
        $text .= "Fetch Interval: {$this->config['fetch_interval']}s\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Signals:\n";
        
        foreach ($this->signals as $type => $signal) {
            $value = $signal ? ($signal['value'] ?? 'N/A') : 'N/A';
            $unit = $signal ? ($signal['unit'] ?? '') : '';
            $text .= "  - {$type}: {$value} {$unit}\n";
        }
        
        $text .= "💰 Purpose: High-frequency gateway to real APIs - cotton, polyester, fiber prices, EUR/CNY, USD/CNY, BDI index, oil price\n";

        return $text;
    }
}

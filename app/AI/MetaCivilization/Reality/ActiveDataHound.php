<?php

namespace App\AI\MetaCivilization\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ActiveDataHound
{
    protected string $houndId;
    protected array $config;
    protected array $sniffTargets;
    protected array $sniffHistory;
    protected array $environmentalRadiance;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const TARGET_COTTON_FUTURES = 'cotton_futures';
    public const TARGET_RED_SEA_SHIPPING = 'red_sea_shipping';
    public const TARGET_EU_TARIFFS = 'eu_tariffs';
    public const TARGET_SUPPLY_CHAIN = 'supply_chain';
    public const TARGET_POLITICAL = 'political';

    public const SNIFF_INTERVAL_MINUTES = 15;

    public function __construct(array $config = [])
    {
        $this->houndId = uniqid('active_hound_', true);
        $this->config = array_merge([
            'sniff_interval' => self::SNIFF_INTERVAL_MINUTES,
            'auto_inject_sandbox' => true,
            'enable_mock' => true,
        ], $config);
        $this->sniffTargets = [
            self::TARGET_COTTON_FUTURES => [
                'name' => 'Global Cotton Futures',
                'url' => 'https://example.com/cotton-futures',
                'enabled' => true,
                'radiance_factor' => 0.9,
            ],
            self::TARGET_RED_SEA_SHIPPING => [
                'name' => 'Red Sea/Suez Canal Shipping',
                'url' => 'https://example.com/red-sea-shipping',
                'enabled' => true,
                'radiance_factor' => 0.85,
            ],
            self::TARGET_EU_TARIFFS => [
                'name' => 'EU Cross-Border Tariffs',
                'url' => 'https://example.com/eu-tariffs',
                'enabled' => true,
                'radiance_factor' => 0.95,
            ],
            self::TARGET_SUPPLY_CHAIN => [
                'name' => 'Prato Textile Supply Chain',
                'url' => 'https://example.com/prato-supply',
                'enabled' => true,
                'radiance_factor' => 0.88,
            ],
        ];
        $this->sniffHistory = [];
        $this->environmentalRadiance = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getHoundId(): string
    {
        return $this->houndId;
    }

    public function sniffAllTargets(): array
    {
        Log::info("[ActiveDataHound] Sniffing all targets", [
            'hound_id' => $this->houndId,
        ]);

        $sniff = [
            'sniff_id' => uniqid('sniff_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
            'targets' => [],
        ];

        foreach ($this->sniffTargets as $targetId => $target) {
            if (!$target['enabled']) {
                continue;
            }

            $sniff['targets'][$targetId] = $this->sniffTarget($targetId);
        }

        $sniff['radiance_updates'] = $this->updateEnvironmentalRadiance($sniff['targets']);
        $sniff['completed_at'] = Carbon::now()->toDateTimeString();

        $this->sniffHistory[] = $sniff;
        $this->updatedAt = Carbon::now();

        return $sniff;
    }

    protected function sniffTarget(string $targetId): array
    {
        if ($this->config['enable_mock']) {
            return $this->mockSniffTarget($targetId);
        }

        return [
            'target_id' => $targetId,
            'target_name' => $this->sniffTargets[$targetId]['name'],
            'success' => false,
            'error' => 'Real sniffing not implemented',
            'data' => null,
        ];
    }

    protected function mockSniffTarget(string $targetId): array
    {
        $data = [];

        switch ($targetId) {
            case self::TARGET_COTTON_FUTURES:
                $data = [
                    'price' => 85.5 + mt_rand(-50, 50) / 10,
                    'change_24h' => (mt_rand(-30, 30) / 100),
                    'volume' => mt_rand(5000, 20000),
                    'delivery_date' => '2026-07-15',
                    'volatility' => mt_rand(10, 30) / 100,
                ];
                break;

            case self::TARGET_RED_SEA_SHIPPING:
                $delayRate = mt_rand(5, 40);
                $data = [
                    'delay_rate_percent' => $delayRate,
                    'average_delay_days' => ceil($delayRate / 10),
                    'vessels_waiting' => mt_rand(10, 80),
                    'route_status' => $delayRate > 25 ? 'congested' : 'normal',
                    'risk_level' => $delayRate > 30 ? 'high' : ($delayRate > 15 ? 'medium' : 'low'),
                ];
                break;

            case self::TARGET_EU_TARIFFS:
                $data = [
                    'textile_tariff_current' => 12.0,
                    'textile_tariff_proposed' => 12.0 + mt_rand(-20, 30) / 10,
                    'carbon_tax_rate' => 85 + mt_rand(-10, 15),
                    'next_review_date' => '2026-06-15',
                    'teu_status' => 'stable',
                ];
                break;

            case self::TARGET_SUPPLY_CHAIN:
                $data = [
                    'prato_delivery_delay_days' => mt_rand(1, 14),
                    'supplier_stability_index' => (100 - mt_rand(5, 40)) / 100,
                    'material_shortage_risk' => mt_rand(10, 60) / 100,
                    'port_genoa_status' => mt_rand(0, 100) > 20 ? 'open' : 'restricted',
                ];
                break;
        }

        $changed = mt_rand(0, 100) > 70;

        return [
            'target_id' => $targetId,
            'target_name' => $this->sniffTargets[$targetId]['name'],
            'success' => true,
            'data' => $data,
            'changed' => $changed,
            'radiance_factor' => $this->sniffTargets[$targetId]['radiance_factor'],
            'sniffed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function updateEnvironmentalRadiance(array $targetResults): array
    {
        $updates = [];

        foreach ($targetResults as $targetId => $result) {
            if (!$result['success'] || !$result['changed']) {
                continue;
            }

            $radianceValue = $this->calculateRadiance($result);

            $this->environmentalRadiance[$targetId] = [
                'value' => $radianceValue,
                'timestamp' => Carbon::now()->toDateTimeString(),
                'target_id' => $targetId,
                'data' => $result['data'],
                'injected_to_sandbox' => $this->config['auto_inject_sandbox'],
            ];

            $updates[$targetId] = $this->environmentalRadiance[$targetId];
        }

        return $updates;
    }

    protected function calculateRadiance(array $result): float
    {
        $baseValue = 0.5;
        $factor = $result['radiance_factor'];

        if (isset($result['data']['volatility'])) {
            $baseValue += $result['data']['volatility'] * 0.3;
        }

        if (isset($result['data']['risk_level'])) {
            $riskMap = ['low' => 0.1, 'medium' => 0.4, 'high' => 0.7];
            $baseValue += ($riskMap[$result['data']['risk_level']] ?? 0.3);
        }

        if (isset($result['data']['change_24h'])) {
            $baseValue += abs($result['data']['change_24h']) * 0.5;
        }

        return min(1.0, max(0.0, $baseValue * $factor));
    }

    public function getEnvironmentalRadiance(): array
    {
        return $this->environmentalRadiance;
    }

    public function getSniffHistory(): array
    {
        return $this->sniffHistory;
    }

    public function toArray(): array
    {
        return [
            'hound_id' => $this->houndId,
            'config' => $this->config,
            'sniff_targets' => $this->sniffTargets,
            'sniff_count' => count($this->sniffHistory),
            'radiance_count' => count($this->environmentalRadiance),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Active Data Hound】\n";
        $text .= "Hound ID: {$this->houndId}\n";
        $text .= "Sniff Interval: {$this->config['sniff_interval']}min\n";
        $text .= "Auto-Inject Sandbox: " . ($this->config['auto_inject_sandbox'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Sniff Targets:\n";
        foreach ($this->sniffTargets as $id => $target) {
            $status = $target['enabled'] ? '✅' : '❌';
            $text .= "  {$status} {$id}: {$target['name']} (radiance: {$target['radiance_factor']})\n";
        }
        $text .= "Sniff Count: " . count($this->sniffHistory) . "\n";
        $text .= "Radiance Updates: " . count($this->environmentalRadiance) . "\n";
        $text .= "👑 Purpose: 24/7 network sniffer - cotton futures, Red Sea delays, EU tariffs - converts changes to Environmental Radiance, injects into 10,000 parallel sandboxes\n";

        return $text;
    }
}

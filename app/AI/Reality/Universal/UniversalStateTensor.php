<?php

namespace App\AI\Reality\Universal;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UniversalStateTensor
{
    protected string $tensorId;
    protected array $layers;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const LAYER_ECONOMIC = 'economic_layer';
    public const LAYER_SOCIAL = 'social_layer';
    public const LAYER_INDUSTRIAL = 'industrial_layer';
    public const LAYER_CAPITAL = 'capital_layer';
    public const LAYER_INFORMATION = 'information_layer';
    public const LAYER_RISK = 'risk_layer';
    public const LAYER_RESOURCE = 'resource_layer';
    public const LAYER_REGION = 'region_layer';
    public const LAYER_TIME = 'time_layer';

    public function __construct(array $config = [])
    {
        $this->tensorId = uniqid('ust_', true);
        $this->layers = $this->initializeLayers();
        $this->config = array_merge([
            'precision' => 8,
            'normalization' => true,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    protected function initializeLayers(): array
    {
        return [
            self::LAYER_ECONOMIC => [
                'gdp' => 0.0,
                'inflation' => 0.0,
                'unemployment' => 0.0,
                'trade_balance' => 0.0,
                'productivity' => 1.0,
            ],
            self::LAYER_SOCIAL => [
                'population' => 8000000000,
                'consumer_sentiment' => 0.5,
                'inequality_index' => 0.3,
                'social_stability' => 0.8,
            ],
            self::LAYER_INDUSTRIAL => [
                'manufacturing_output' => 100.0,
                'services_output' => 100.0,
                'tech_intensity' => 0.3,
                'automation_rate' => 0.2,
            ],
            self::LAYER_CAPITAL => [
                'total_capital' => 100000000000000,
                'capital_velocity' => 1.0,
                'interest_rate' => 0.03,
                'market_liquidity' => 0.8,
            ],
            self::LAYER_INFORMATION => [
                'knowledge_stock' => 1.0,
                'information_diffusion' => 0.5,
                'tech_adoption_rate' => 0.1,
            ],
            self::LAYER_RISK => [
                'systemic_risk' => 0.1,
                'market_risk' => 0.2,
                'supply_chain_risk' => 0.15,
                'geopolitical_risk' => 0.1,
            ],
            self::LAYER_RESOURCE => [
                'energy_available' => 1.0,
                'material_available' => 1.0,
                'resource_scarcity' => 0.1,
            ],
            self::LAYER_REGION => [
                'regions' => [],
                'inter_region_trade' => 0.0,
                'regional_imbalance' => 0.2,
            ],
            self::LAYER_TIME => [
                'cycle_phase' => 'expansion',
                'cycle_position' => 0.3,
                'time_step' => 0,
            ],
        ];
    }

    public function getTensorId(): string
    {
        return $this->tensorId;
    }

    public function build(array $input): array
    {
        Log::info("[UniversalStateTensor] Building universal state tensor", [
            'tensor_id' => $this->tensorId,
        ]);

        $state = $this->layers;

        if (isset($input['economy'])) {
            $state[self::LAYER_ECONOMIC] = array_merge(
                $state[self::LAYER_ECONOMIC],
                $input['economy']
            );
        }

        if (isset($input['society'])) {
            $state[self::LAYER_SOCIAL] = array_merge(
                $state[self::LAYER_SOCIAL],
                $input['society']
            );
        }

        if (isset($input['industry'])) {
            $state[self::LAYER_INDUSTRIAL] = array_merge(
                $state[self::LAYER_INDUSTRIAL],
                $input['industry']
            );
        }

        if (isset($input['capital'])) {
            $state[self::LAYER_CAPITAL] = array_merge(
                $state[self::LAYER_CAPITAL],
                $input['capital']
            );
        }

        if (isset($input['data'])) {
            $state[self::LAYER_INFORMATION] = array_merge(
                $state[self::LAYER_INFORMATION],
                $input['data']
            );
        }

        if (isset($input['risk'])) {
            $state[self::LAYER_RISK] = array_merge(
                $state[self::LAYER_RISK],
                $input['risk']
            );
        }

        if (isset($input['resources'])) {
            $state[self::LAYER_RESOURCE] = array_merge(
                $state[self::LAYER_RESOURCE],
                $input['resources']
            );
        }

        if (isset($input['regions'])) {
            $state[self::LAYER_REGION]['regions'] = $input['regions'];
        }

        $state[self::LAYER_TIME]['time_step'] += 1;

        if ($this->config['normalization']) {
            $state = $this->normalize($state);
        }

        $this->layers = $state;
        $this->updatedAt = Carbon::now();

        Log::info("[UniversalStateTensor] Universal state tensor built", [
            'tensor_id' => $this->tensorId,
            'time_step' => $state[self::LAYER_TIME]['time_step'],
        ]);

        return $state;
    }

    protected function normalize(array $state): array
    {
        foreach ($state as $layer => $values) {
            if (is_array($values)) {
                foreach ($values as $key => $value) {
                    if (is_float($value) || is_int($value)) {
                        $state[$layer][$key] = round($value, $this->config['precision']);
                    }
                }
            }
        }
        return $state;
    }

    public function getLayer(string $layerName): ?array
    {
        return $this->layers[$layerName] ?? null;
    }

    public function getLayers(): array
    {
        return $this->layers;
    }

    public function getValue(string $path, $default = null)
    {
        $parts = explode('.', $path);
        $value = $this->layers;

        foreach ($parts as $part) {
            if (!isset($value[$part])) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    public function toArray(): array
    {
        return [
            'tensor_id' => $this->tensorId,
            'layers' => $this->layers,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Universal State Tensor】\n";
        $text .= "Tensor ID: {$this->tensorId}\n";
        $text .= "Time Step: " . $this->layers[self::LAYER_TIME]['time_step'] . "\n";
        $text .= "Cycle Phase: " . $this->layers[self::LAYER_TIME]['cycle_phase'] . "\n\n";

        $text .= "--- Key Indicators ---\n";
        $text .= "📊 Economic: GDP=" . number_format($this->layers[self::LAYER_ECONOMIC]['gdp'] / 1000000000000, 2) . "T | ";
        $text .= "Inflation=" . ($this->layers[self::LAYER_ECONOMIC]['inflation'] * 100) . "%\n";
        $text .= "💰 Capital: Total=" . number_format($this->layers[self::LAYER_CAPITAL]['total_capital'] / 1000000000000, 2) . "T | ";
        $text .= "Velocity=" . number_format($this->layers[self::LAYER_CAPITAL]['capital_velocity'], 2) . "x\n";
        $text .= "⚠️ Risk: Systemic=" . ($this->layers[self::LAYER_RISK]['systemic_risk'] * 100) . "% | ";
        $text .= "Market=" . ($this->layers[self::LAYER_RISK]['market_risk'] * 100) . "%\n";

        return $text;
    }
}

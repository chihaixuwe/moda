<?php

namespace App\AI\Temporal;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class VelocityTracker
{
    protected array $trackingData;

    protected array $velocityHistory;

    public function __construct()
    {
        $this->trackingData = [];
        $this->velocityHistory = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function track(string $entityId, string $entityType, float $value, array $metadata = []): array
    {
        $trackId = uniqid('velocity_track_', true);

        Log::info('[VelocityTracker] Tracking entity velocity', [
            'track_id' => $trackId,
            'entity_id' => $entityId,
            'entity_type' => $entityType,
            'value' => $value,
        ]);

        $dataPoint = [
            'track_id' => $trackId,
            'entity_id' => $entityId,
            'entity_type' => $entityType,
            'value' => $value,
            'metadata' => $metadata,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'timestamp_unix' => Carbon::now()->timestamp,
        ];

        if (!isset($this->trackingData[$entityId])) {
            $this->trackingData[$entityId] = [
                'entity_id' => $entityId,
                'entity_type' => $entityType,
                'data_points' => [],
                'created_at' => Carbon::now()->toDateTimeString(),
            ];
        }

        $this->trackingData[$entityId]['data_points'][] = $dataPoint;

        if (count($this->trackingData[$entityId]['data_points']) > 100) {
            array_shift($this->trackingData[$entityId]['data_points']);
        }

        return $dataPoint;
    }

    public function calculateVelocity(string $entityId, string $windowType = '1h'): array
    {
        if (!isset($this->trackingData[$entityId])) {
            return [
                'success' => false,
                'error' => 'Entity not being tracked',
            ];
        }

        $data = $this->trackingData[$entityId];
        $points = $data['data_points'];

        if (count($points) < 2) {
            return [
                'success' => true,
                'entity_id' => $entityId,
                'entity_type' => $data['entity_type'],
                'velocity' => 0,
                'acceleration' => 0,
                'data_points_count' => count($points),
                'message' => 'Insufficient data points',
            ];
        }

        $window = $this->parseWindow($windowType);
        $windowPoints = $this->getPointsInWindow($points, $window);

        if (count($windowPoints) < 2) {
            return [
                'success' => true,
                'entity_id' => $entityId,
                'entity_type' => $data['entity_type'],
                'velocity' => 0,
                'acceleration' => 0,
                'data_points_count' => count($windowPoints),
                'window_type' => $windowType,
                'message' => 'Insufficient points in window',
            ];
        }

        $velocity = $this->calculateRawVelocity($windowPoints);
        $acceleration = $this->calculateAcceleration($points);
        $momentum = $this->calculateMomentum($windowPoints);
        $trend = $this->determineTrend($velocity, $acceleration);

        $result = [
            'success' => true,
            'entity_id' => $entityId,
            'entity_type' => $data['entity_type'],
            'window_type' => $windowType,
            'data_points_count' => count($windowPoints),
            'velocity' => $velocity,
            'velocity_per_hour' => $velocity * 3600,
            'velocity_per_day' => $velocity * 86400,
            'acceleration' => $acceleration,
            'momentum' => $momentum,
            'trend' => $trend,
            'current_value' => end($windowPoints)['value'],
            'previous_value' => $windowPoints[0]['value'],
            'value_change' => end($windowPoints)['value'] - $windowPoints[0]['value'],
        ];

        $this->recordVelocityHistory($entityId, $result);

        return $result;
    }

    public function compareVelocities(array $entityIds, string $windowType = '1h'): array
    {
        $results = [];

        foreach ($entityIds as $entityId) {
            $results[$entityId] = $this->calculateVelocity($entityId, $windowType);
        }

        $sorted = $results;
        usort($sorted, fn($a, $b) => ($b['velocity'] ?? 0) <=> ($a['velocity'] ?? 0));

        return [
            'window_type' => $windowType,
            'entities_count' => count($entityIds),
            'results' => $results,
            'fastest' => $sorted[0] ?? null,
            'slowest' => end($sorted) ?: null,
            'average_velocity' => $this->calculateAverageVelocity($results),
        ];
    }

    public function detectBurst(string $entityId, float $thresholdMultiplier = 2.0): array
    {
        $velocity = $this->calculateVelocity($entityId, '1h');

        if (!$velocity['success']) {
            return $velocity;
        }

        $history = $this->getVelocityHistory($entityId, 24);

        if (count($history) < 2) {
            return [
                'success' => true,
                'entity_id' => $entityId,
                'burst_detected' => false,
                'message' => 'Insufficient history',
            ];
        }

        $averageVelocity = $this->calculateAverageVelocity($history);
        $currentVelocity = $velocity['velocity'];
        $ratio = $averageVelocity > 0 ? $currentVelocity / $averageVelocity : 0;

        $burstDetected = $ratio >= $thresholdMultiplier && $currentVelocity > 0;

        return [
            'success' => true,
            'entity_id' => $entityId,
            'burst_detected' => $burstDetected,
            'current_velocity' => $currentVelocity,
            'average_velocity' => $averageVelocity,
            'ratio' => $ratio,
            'threshold_multiplier' => $thresholdMultiplier,
            'severity' => $burstDetected ? ($ratio > 3 ? 'extreme' : ($ratio > 2.5 ? 'high' : 'medium')) : 'none',
        ];
    }

    protected function parseWindow(string $windowType): array
    {
        $unit = substr($windowType, -1);
        $value = (int)substr($windowType, 0, -1);

        $seconds = match ($unit) {
            'm' => $value * 60,
            'h' => $value * 3600,
            'd' => $value * 86400,
            'w' => $value * 604800,
            default => 3600,
        };

        return [
            'type' => $windowType,
            'value' => $value,
            'unit' => $unit,
            'seconds' => $seconds,
        ];
    }

    protected function getPointsInWindow(array $points, array $window): array
    {
        $now = Carbon::now()->timestamp;
        $cutoff = $now - $window['seconds'];

        return array_filter($points, fn($p) => $p['timestamp_unix'] >= $cutoff);
    }

    protected function calculateRawVelocity(array $points): float
    {
        if (count($points) < 2) {
            return 0;
        }

        $first = $points[0];
        $last = end($points);
        $timeDiff = $last['timestamp_unix'] - $first['timestamp_unix'];
        $valueDiff = $last['value'] - $first['value'];

        if ($timeDiff == 0) {
            return 0;
        }

        return $valueDiff / $timeDiff;
    }

    protected function calculateAcceleration(array $points): float
    {
        if (count($points) < 3) {
            return 0;
        }

        $recent = array_slice($points, -4);
        $velocities = [];

        for ($i = 1; $i < count($recent); $i++) {
            $v1 = $recent[$i - 1]['value'];
            $v2 = $recent[$i]['value'];
            $t1 = $recent[$i - 1]['timestamp_unix'];
            $t2 = $recent[$i]['timestamp_unix'];
            $timeDiff = $t2 - $t1;

            if ($timeDiff > 0) {
                $velocities[] = ($v2 - $v1) / $timeDiff;
            }
        }

        if (count($velocities) < 2) {
            return 0;
        }

        return end($velocities) - $velocities[0];
    }

    protected function calculateMomentum(array $points): float
    {
        if (count($points) < 2) {
            return 0;
        }

        $recent = array_slice($points, -10);
        $total = 0;
        $weightSum = 0;

        foreach ($recent as $i => $point) {
            $weight = ($i + 1) / count($recent);
            $total += $point['value'] * $weight;
            $weightSum += $weight;
        }

        return $weightSum > 0 ? $total / $weightSum : 0;
    }

    protected function determineTrend(float $velocity, float $acceleration): string
    {
        if ($velocity > 0.01 && $acceleration > 0) {
            return 'accelerating_up';
        }

        if ($velocity > 0.01) {
            return 'rising';
        }

        if ($velocity < -0.01 && $acceleration < 0) {
            return 'accelerating_down';
        }

        if ($velocity < -0.01) {
            return 'falling';
        }

        return 'stable';
    }

    protected function recordVelocityHistory(string $entityId, array $velocityResult): void
    {
        if (!isset($this->velocityHistory[$entityId])) {
            $this->velocityHistory[$entityId] = [];
        }

        $this->velocityHistory[$entityId][] = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'velocity' => $velocityResult['velocity'] ?? 0,
            'acceleration' => $velocityResult['acceleration'] ?? 0,
        ];

        if (count($this->velocityHistory[$entityId]) > 100) {
            array_shift($this->velocityHistory[$entityId]);
        }
    }

    protected function getVelocityHistory(string $entityId, int $limit = 24): array
    {
        $history = $this->velocityHistory[$entityId] ?? [];
        return array_slice($history, -$limit);
    }

    protected function calculateAverageVelocity(array $velocityResults): float
    {
        $velocities = array_filter(array_map(fn($r) => $r['velocity'] ?? null, $velocityResults));

        if (empty($velocities)) {
            return 0;
        }

        return array_sum($velocities) / count($velocities);
    }

    public function getTrackedEntities(): array
    {
        return array_keys($this->trackingData);
    }

    public function toArray(): array
    {
        return [
            'tracked_entities_count' => count($this->trackingData),
            'tracked_entities' => $this->getTrackedEntities(),
        ];
    }
}

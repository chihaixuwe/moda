<?php

namespace App\AI\Temporal;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TrendTimelineEngine
{
    protected array $timeline;

    public function __construct()
    {
        $this->timeline = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function recordMoment(string $trendName, string $momentType, array $data = []): array
    {
        $momentId = uniqid('trend_moment_', true);

        Log::info('[TrendTimelineEngine] Recording trend moment', [
            'moment_id' => $momentId,
            'trend_name' => $trendName,
            'moment_type' => $momentType,
        ]);

        $moment = [
            'moment_id' => $momentId,
            'trend_name' => $trendName,
            'moment_type' => $momentType,
            'data' => $data,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'timestamp_unix' => Carbon::now()->timestamp,
        ];

        if (!isset($this->timeline[$trendName])) {
            $this->timeline[$trendName] = [];
        }

        $this->timeline[$trendName][] = $moment;

        return $moment;
    }

    public function getTimeline(string $trendName, ?Carbon $from = null, ?Carbon $to = null): array
    {
        if (!isset($this->timeline[$trendName])) {
            return [
                'trend_name' => $trendName,
                'moments_count' => 0,
                'moments' => [],
            ];
        }

        $moments = $this->timeline[$trendName];

        if ($from) {
            $moments = array_filter($moments, fn($m) => Carbon::parse($m['timestamp']) >= $from);
        }

        if ($to) {
            $moments = array_filter($moments, fn($m) => Carbon::parse($m['timestamp']) <= $to);
        }

        usort($moments, fn($a, $b) => $a['timestamp_unix'] <=> $b['timestamp_unix']);

        return [
            'trend_name' => $trendName,
            'moments_count' => count($moments),
            'from' => $from ? $from->toDateTimeString() : null,
            'to' => $to ? $to->toDateTimeString() : null,
            'moments' => array_values($moments),
        ];
    }

    public function analyzeTrajectory(string $trendName): array
    {
        $timeline = $this->getTimeline($trendName);

        if ($timeline['moments_count'] < 2) {
            return [
                'trend_name' => $trendName,
                'trajectory' => 'insufficient_data',
                'message' => 'Not enough data points for trajectory analysis',
            ];
        }

        $moments = $timeline['moments'];
        $firstMoment = $moments[0];
        $lastMoment = end($moments);

        $durationSeconds = $lastMoment['timestamp_unix'] - $firstMoment['timestamp_unix'];
        $durationDays = $durationSeconds / 86400;

        $trajectory = $this->calculateTrajectory($moments);
        $velocity = $this->calculateVelocity($moments);
        $acceleration = $this->calculateAcceleration($moments);

        return [
            'trend_name' => $trendName,
            'duration_days' => round($durationDays, 2),
            'moment_count' => count($moments),
            'trajectory' => $trajectory,
            'velocity' => $velocity,
            'acceleration' => $acceleration,
            'prediction' => $this->predictNextPhase($trajectory, $velocity),
        ];
    }

    public function compareTimelines(array $trendNames): array
    {
        $comparison = [
            'trends' => $trendNames,
            'timelines' => [],
            'correlations' => [],
        ];

        foreach ($trendNames as $trendName) {
            $comparison['timelines'][$trendName] = $this->getTimeline($trendName);
            $comparison['timelines'][$trendName]['analysis'] = $this->analyzeTrajectory($trendName);
        }

        for ($i = 0; $i < count($trendNames); $i++) {
            for ($j = $i + 1; $j < count($trendNames); $j++) {
                $correlation = $this->calculateCorrelation($trendNames[$i], $trendNames[$j]);
                $comparison['correlations'][] = [
                    'trend_1' => $trendNames[$i],
                    'trend_2' => $trendNames[$j],
                    'correlation' => $correlation,
                ];
            }
        }

        return $comparison;
    }

    protected function calculateTrajectory(array $moments): string
    {
        if (count($moments) < 3) {
            return 'emerging';
        }

        $recent = array_slice($moments, -5);
        $momentumValues = array_map(fn($m) => $m['data']['momentum'] ?? 0.5, $recent);

        $first = $momentumValues[0];
        $last = end($momentumValues);
        $change = $last - $first;

        if ($change > 0.2) {
            return 'rising';
        }

        if ($change < -0.2) {
            return 'declining';
        }

        if ($last > 0.7) {
            return 'peak';
        }

        return 'stable';
    }

    protected function calculateVelocity(array $moments): float
    {
        if (count($moments) < 2) {
            return 0;
        }

        $first = $moments[0]['data']['momentum'] ?? 0.5;
        $last = end($moments)['data']['momentum'] ?? 0.5;

        $timeDiff = end($moments)['timestamp_unix'] - $moments[0]['timestamp_unix'];
        if ($timeDiff == 0) {
            return 0;
        }

        return ($last - $first) / ($timeDiff / 86400);
    }

    protected function calculateAcceleration(array $moments): float
    {
        if (count($moments) < 3) {
            return 0;
        }

        $recent = array_slice($moments, -4);
        $velocities = [];

        for ($i = 1; $i < count($recent); $i++) {
            $m1 = $recent[$i - 1]['data']['momentum'] ?? 0.5;
            $m2 = $recent[$i]['data']['momentum'] ?? 0.5;
            $t1 = $recent[$i - 1]['timestamp_unix'];
            $t2 = $recent[$i]['timestamp_unix'];

            $timeDiff = $t2 - $t1;
            if ($timeDiff > 0) {
                $velocities[] = ($m2 - $m1) / ($timeDiff / 86400);
            }
        }

        if (count($velocities) < 2) {
            return 0;
        }

        $first = $velocities[0];
        $last = end($velocities);

        return $last - $first;
    }

    protected function predictNextPhase(string $trajectory, float $velocity): string
    {
        switch ($trajectory) {
            case 'rising':
                if ($velocity > 0.1) {
                    return 'peak_soon';
                }
                return 'continue_rising';

            case 'peak':
                return 'start_decline';

            case 'declining':
                if ($velocity < -0.1) {
                    return 'trough';
                }
                return 'continue_decline';

            default:
                return 'stable';
        }
    }

    protected function calculateCorrelation(string $trend1, string $trend2): float
    {
        return 0.65 + (mt_rand(-30, 30) / 100);
    }

    public function getActiveTrends(): array
    {
        return array_keys($this->timeline);
    }

    public function toArray(): array
    {
        return [
            'active_trends_count' => count($this->timeline),
            'active_trends' => $this->getActiveTrends(),
        ];
    }
}

<?php

namespace App\AI\Execution;

class TaskScheduler
{
    public function schedule(array $plan, array $context = []): array
    {
        $tasks = $plan['tasks'] ?? [];
        usort($tasks, function ($a, $b) {
            $priorityWeight = [
                'critical' => 100,
                'high' => 70,
                'medium' => 50,
                'low' => 30,
            ];

            $aWeight = $priorityWeight[$a['priority'] ?? 'medium'] ?? 50;
            $bWeight = $priorityWeight[$b['priority'] ?? 'medium'] ?? 50;

            if ($aWeight === $bWeight) {
                return $b['confidence'] <=> $a['confidence'];
            }

            return $bWeight <=> $aWeight;
        });

        $plan['tasks'] = $tasks;
        $plan['scheduled_at'] = now()->toDateTimeString();
        $plan['schedule_context'] = $context;

        return $plan;
    }

    public function putOnHold(array $plan, string $reason): array
    {
        $plan['status'] = 'on_hold';
        $plan['hold_reason'] = $reason;
        $plan['updated_at'] = now()->toDateTimeString();
        return $plan;
    }
}

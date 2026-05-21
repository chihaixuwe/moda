<?php

namespace App\AI\Contracts;

interface TrendAnalysisContract extends AgentResponseContract
{
    public function analyzeTrends(array $context = []): array;
}

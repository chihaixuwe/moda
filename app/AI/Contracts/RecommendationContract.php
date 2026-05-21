<?php

namespace App\AI\Contracts;

interface RecommendationContract extends AgentResponseContract
{
    public function recommendOutfit(string $userId, array $context = []): array;
}

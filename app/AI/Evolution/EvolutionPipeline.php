<?php

namespace App\AI\Evolution;

class EvolutionPipeline
{
    protected TasteEvolutionTracker $tasteTracker;
    protected TrendEvolutionEngine $trendEngine;
    protected StyleMutationEngine $styleEngine;

    public function __construct(
        TasteEvolutionTracker $tasteTracker,
        TrendEvolutionEngine $trendEngine,
        StyleMutationEngine $styleEngine
    ) {
        $this->tasteTracker = $tasteTracker;
        $this->trendEngine = $trendEngine;
        $this->styleEngine = $styleEngine;
    }

    public function evolve(array $eventContext, array $parameters = []): array
    {
        $result = [];

        if (!empty($eventContext['taste'])) {
            $result['taste'] = $this->tasteTracker->recordBehavior($eventContext['taste']);
        }

        if (!empty($eventContext['trend_signal'])) {
            $result['trend'] = $this->trendEngine->updateTrendSignal($eventContext['trend_signal']);
        }

        if (!empty($eventContext['style_profile'])) {
            $result['style'] = $this->styleEngine->mutateStyleProfile($eventContext['style_profile'], $parameters['style_mutation'] ?? []);
        }

        $result['evolved_at'] = now()->toDateTimeString();

        return $result;
    }
}

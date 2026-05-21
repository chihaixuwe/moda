<?php

namespace App\AI\Identity;

class IdentityEvolutionEngine
{
    public const EVOLUTION_STAGE_DISCOVERY = 'discovery';
    public const EVOLUTION_STAGE_EXPERIMENTATION = 'experimentation';
    public const EVOLUTION_STAGE_CONSOLIDATION = 'consolidation';
    public const EVOLUTION_STAGE_MASTERY = 'mastery';

    public const CHANGE_TYPE_INCREMENTAL = 'incremental';
    public const CHANGE_TYPE_DISRUPTIVE = 'disruptive';
    public const CHANGE_TYPE_CYCLICAL = 'cyclical';
    public const CHANGE_TYPE_MATURATION = 'maturation';

    private $userId;
    private $userIdentityGraph;
    private $styleGenome;
    private $fashionPersonality;
    private $evolutionData = [];

    public function __construct(
        string $userId,
        UserIdentityGraph $userIdentityGraph = null,
        StyleGenome $styleGenome = null,
        FashionPersonalityEngine $fashionPersonality = null
    ) {
        $this->userId = $userId;
        $this->userIdentityGraph = $userIdentityGraph ?? new UserIdentityGraph($userId);
        $this->styleGenome = $styleGenome ?? new StyleGenome($userId);
        $this->fashionPersonality = $fashionPersonality ?? new FashionPersonalityEngine($userId, $this->styleGenome);
        $this->evolutionData = $this->initializeEvolution();
    }

    private function initializeEvolution(): array
    {
        return [
            'current_stage' => self::EVOLUTION_STAGE_DISCOVERY,
            'stage_history' => [
                [
                    'stage' => self::EVOLUTION_STAGE_DISCOVERY,
                    'entered_at' => time(),
                    'duration_days' => 0
                ]
            ],
            'evolution_metrics' => [
                'identity_stability' => 0.1,
                'style_coherence' => 0.2,
                'confidence_growth' => 0.0,
                'exploration_breadth' => 0.1,
                'self_certainty' => 0.1
            ],
            'change_patterns' => [],
            'critical_moments' => [],
            'learning_opportunities' => [],
            'predictions' => [],
            'evolution_log' => [],
            'created_at' => time(),
            'updated_at' => time()
        ];
    }

    public function getEvolutionData(): array
    {
        return $this->evolutionData;
    }

    public function processEvolutionCycle(array $inputData): array
    {
        $cycle = [
            'cycle_id' => uniqid('evolution_cycle_', true),
            'timestamp' => time(),
            'input_data' => $inputData,
            'analyses' => [],
            'updates' => [],
            'predictions' => [],
            'recommendations' => []
        ];

        $cycle['analyses'] = $this->analyzeInput($inputData);
        $cycle['updates'] = $this->updateIdentityComponents($cycle['analyses']);
        $this->updateEvolutionMetrics($cycle);
        $cycle['predictions'] = $this->predictFutureEvolution();
        $cycle['recommendations'] = $this->generateRecommendations();

        $this->logEvolutionCycle($cycle);
        $this->checkStageTransition();

        return $cycle;
    }

    private function analyzeInput(array $inputData): array
    {
        $analyses = [
            'behavioral_patterns' => $this->detectBehavioralPatterns($inputData),
            'style_shifts' => $this->detectStyleShifts($inputData),
            'emotional_signals' => $this->detectEmotionalSignals($inputData),
            'social_influences' => $this->detectSocialInfluences($inputData),
            'contextual_factors' => $this->detectContextualFactors($inputData)
        ];

        return $analyses;
    }

    private function detectBehavioralPatterns(array $inputData): array
    {
        $patterns = [
            'consistency' => 0.5,
            'exploration_level' => 0.5,
            'decision_speed' => 0.5,
            'engagement_depth' => 0.5,
            'brand_loyalty' => 0.5
        ];

        if (isset($inputData['behaviors'])) {
            $behaviors = $inputData['behaviors'];
            
            if (isset($behaviors['repeat_purchases'])) {
                $patterns['consistency'] = min(1, $patterns['consistency'] + 0.2);
                $patterns['brand_loyalty'] = min(1, $patterns['brand_loyalty'] + 0.25);
            }

            if (isset($behaviors['new_brands'])) {
                $patterns['exploration_level'] = min(1, $patterns['exploration_level'] + 0.3);
                $patterns['brand_loyalty'] = max(0, $patterns['brand_loyalty'] - 0.1);
            }

            if (isset($behaviors['decision_time'])) {
                $dt = $behaviors['decision_time'];
                $patterns['decision_speed'] = $dt < 60 ? 0.8 : ($dt < 300 ? 0.5 : 0.2);
            }

            if (isset($behaviors['view_depth'])) {
                $patterns['engagement_depth'] = $behaviors['view_depth'] > 5 ? 0.7 : 0.4;
            }
        }

        return $patterns;
    }

    private function detectStyleShifts(array $inputData): array
    {
        $shifts = [
            'detected' => false,
            'magnitude' => 0,
            'direction' => null,
            'confidence' => 0,
            'affected_dimensions' => []
        ];

        if (isset($inputData['style_data'])) {
            $styleData = $inputData['style_data'];
            $currentProfile = $this->styleGenome->getExpressionProfile();

            if (!empty($currentProfile['style_dimensions'])) {
                $differences = [];
                foreach ($styleData as $dimension => $newValue) {
                    if (isset($currentProfile['style_dimensions'][$dimension])) {
                        $oldValue = $currentProfile['style_dimensions'][$dimension];
                        $diff = abs($newValue - $oldValue);
                        if ($diff > 0.3) {
                            $differences[] = [
                                'dimension' => $dimension,
                                'old_value' => $oldValue,
                                'new_value' => $newValue,
                                'difference' => $diff
                            ];
                        }
                    }
                }

                if (!empty($differences)) {
                    $shifts['detected'] = true;
                    $shifts['magnitude'] = array_sum(array_column($differences, 'difference')) / count($differences);
                    $shifts['affected_dimensions'] = array_column($differences, 'dimension');
                    $shifts['confidence'] = min(1, $shifts['magnitude'] * 2);
                    $shifts['direction'] = $this->determineShiftDirection($differences);
                }
            }
        }

        return $shifts;
    }

    private function determineShiftDirection(array $differences): string
    {
        $positive = 0;
        $negative = 0;

        foreach ($differences as $diff) {
            if ($diff['new_value'] > $diff['old_value']) {
                $positive++;
            } else {
                $negative++;
            }
        }

        if ($positive > $negative) {
            return 'towards_exploration';
        } elseif ($negative > $positive) {
            return 'towards_consolidation';
        }
        return 'mixed';
    }

    private function detectEmotionalSignals(array $inputData): array
    {
        $signals = [
            'sentiment' => 0.5,
            'excitement' => 0.5,
            'confidence' => 0.5,
            'satisfaction' => 0.5,
            'frustration' => 0.0
        ];

        if (isset($inputData['emotional_data'])) {
            $emotionalData = $inputData['emotional_data'];
            
            if (isset($emotionalData['rating'])) {
                $signals['sentiment'] = $emotionalData['rating'] / 5;
                $signals['satisfaction'] = $signals['sentiment'];
            }

            if (isset($emotionalData['review_text'])) {
                $text = strtolower($emotionalData['review_text']);
                $positiveWords = ['love', 'great', 'amazing', 'perfect', 'beautiful'];
                $negativeWords = ['hate', 'bad', 'terrible', 'awful', 'disappointed'];

                $positiveCount = preg_match_all('/' . implode('|', $positiveWords) . '/', $text);
                $negativeCount = preg_match_all('/' . implode('|', $negativeWords) . '/', $text);

                if ($positiveCount > $negativeCount) {
                    $signals['excitement'] = min(1, $signals['excitement'] + 0.3);
                } elseif ($negativeCount > $positiveCount) {
                    $signals['frustration'] = min(1, $signals['frustration'] + 0.3);
                }
            }

            if (isset($emotionalData['return_request'])) {
                $signals['frustration'] = min(1, $signals['frustration'] + 0.5);
                $signals['satisfaction'] = max(0, $signals['satisfaction'] - 0.3);
            }
        }

        return $signals;
    }

    private function detectSocialInfluences(array $inputData): array
    {
        $influences = [
            'peer_influence' => 0.0,
            'trend_influence' => 0.0,
            'celebrity_influence' => 0.0,
            'media_influence' => 0.0,
            'community_influence' => 0.0
        ];

        if (isset($inputData['social_data'])) {
            $socialData = $inputData['social_data'];

            if (isset($socialData['friend_purchases'])) {
                $influences['peer_influence'] = min(1, $influences['peer_influence'] + 0.4);
            }

            if (isset($socialData['trending_items'])) {
                $influences['trend_influence'] = min(1, $influences['trend_influence'] + 0.3);
            }

            if (isset($socialData['celebrity_endorsement'])) {
                $influences['celebrity_influence'] = min(1, $influences['celebrity_influence'] + 0.5);
            }

            if (isset($socialData['media_features'])) {
                $influences['media_influence'] = min(1, $influences['media_influence'] + 0.3);
            }

            if (isset($socialData['community_activity'])) {
                $influences['community_influence'] = min(1, $influences['community_influence'] + 0.4);
            }
        }

        return $influences;
    }

    private function detectContextualFactors(array $inputData): array
    {
        $factors = [
            'seasonal' => null,
            'occasion' => null,
            'lifecycle' => null,
            'environmental' => [],
            'temporal' => []
        ];

        if (isset($inputData['context'])) {
            $context = $inputData['context'];

            if (isset($context['season'])) {
                $factors['seasonal'] = $context['season'];
            }

            if (isset($context['occasion'])) {
                $factors['occasion'] = $context['occasion'];
            }

            if (isset($context['lifecycle_event'])) {
                $factors['lifecycle'] = $context['lifecycle_event'];
            }

            if (isset($context['location'])) {
                $factors['environmental']['location'] = $context['location'];
            }

            if (isset($context['weather'])) {
                $factors['environmental']['weather'] = $context['weather'];
            }

            if (isset($context['time_of_day'])) {
                $factors['temporal']['time_of_day'] = $context['time_of_day'];
            }

            if (isset($context['day_of_week'])) {
                $factors['temporal']['day_of_week'] = $context['day_of_week'];
            }
        }

        return $factors;
    }

    private function updateIdentityComponents(array $analyses): array
    {
        $updates = [
            'style_genome' => [],
            'personality' => [],
            'identity_graph' => []
        ];

        if (!empty($analyses['behavioral_patterns'])) {
            $patterns = $analyses['behavioral_patterns'];
            
            if ($patterns['exploration_level'] > 0.6) {
                $this->fashionPersonality->updateFashionExpression(
                    FashionPersonalityEngine::EXPRESSION_EXPERIMENTAL,
                    $patterns['exploration_level']
                );
                $updates['personality'][] = 'experimental_expression_increased';
            }

            if ($patterns['consistency'] > 0.7) {
                $this->fashionPersonality->updateFashionExpression(
                    FashionPersonalityEngine::EXPRESSION_CLASSIC,
                    $patterns['consistency']
                );
                $updates['personality'][] = 'classic_expression_increased';
            }
        }

        if (!empty($analyses['emotional_signals'])) {
            $signals = $analyses['emotional_signals'];
            
            $this->fashionPersonality->updateConfidence($signals['confidence']);
            $updates['personality'][] = 'confidence_updated';

            if ($signals['frustration'] > 0.5) {
                $this->recordCriticalMoment('frustration_event', $signals);
                $updates['personality'][] = 'frustration_recorded';
            }
        }

        if (!empty($analyses['style_shifts']) && $analyses['style_shifts']['detected']) {
            $shift = $analyses['style_shifts'];
            $this->recordChangePattern(self::CHANGE_TYPE_DISRUPTIVE, $shift);
            $updates['style_genome'][] = 'style_shift_detected';

            if ($shift['magnitude'] > 0.5) {
                $this->recordCriticalMoment('major_style_shift', $shift);
                $updates['style_genome'][] = 'critical_moment_recorded';
            }
        }

        if (!empty($analyses['social_influences'])) {
            $influences = $analyses['social_influences'];
            
            foreach ($influences as $type => $strength) {
                if ($strength > 0.5) {
                    $this->userIdentityGraph->addInfluence($type, 'social', $strength);
                    $updates['identity_graph'][] = "social_influence_${type}_added";
                }
            }
        }

        return $updates;
    }

    private function updateEvolutionMetrics(array $cycle): void
    {
        $metrics = &$this->evolutionData['evolution_metrics'];
        $learningRate = 0.1;

        $totalUpdates = count($cycle['updates']['style_genome']) +
                       count($cycle['updates']['personality']) +
                       count($cycle['updates']['identity_graph']);

        if ($totalUpdates > 0) {
            $metrics['identity_stability'] = max(0.1, $metrics['identity_stability'] - $totalUpdates * 0.02);
        } else {
            $metrics['identity_stability'] = min(1, $metrics['identity_stability'] + 0.05);
        }

        $styleShifts = $cycle['analyses']['style_shifts'];
        if ($styleShifts['detected']) {
            $metrics['style_coherence'] = max(0.1, $metrics['style_coherence'] - $styleShifts['magnitude'] * 0.1);
        } else {
            $metrics['style_coherence'] = min(1, $metrics['style_coherence'] + 0.03);
        }

        $emotionalSignals = $cycle['analyses']['emotional_signals'];
        $confidenceChange = $emotionalSignals['confidence'] - 0.5;
        $metrics['confidence_growth'] = max(0, min(1, $metrics['confidence_growth'] + $confidenceChange * 0.1));

        $behavioralPatterns = $cycle['analyses']['behavioral_patterns'];
        $metrics['exploration_breadth'] = $metrics['exploration_breadth'] +
            ($behavioralPatterns['exploration_level'] - $metrics['exploration_breadth']) * $learningRate;

        $metrics['self_certainty'] = ($metrics['identity_stability'] + $metrics['style_coherence'] + $metrics['confidence_growth']) / 3;

        $this->evolutionData['updated_at'] = time();
    }

    private function predictFutureEvolution(): array
    {
        $predictions = [
            'short_term' => [],
            'medium_term' => [],
            'long_term' => [],
            'risks' => [],
            'opportunities' => []
        ];

        $metrics = $this->evolutionData['evolution_metrics'];

        if ($metrics['exploration_breadth'] > 0.6 && $metrics['identity_stability'] > 0.5) {
            $predictions['short_term'][] = [
                'type' => 'style_exploration',
                'confidence' => 0.7,
                'description' => 'User likely to continue exploring new styles while maintaining core identity'
            ];
        }

        if ($metrics['confidence_growth'] > 0.6) {
            $predictions['short_term'][] = [
                'type' => 'confidence_boost',
                'confidence' => 0.8,
                'description' => 'User likely to make bolder style choices with increasing confidence'
            ];
        }

        if ($metrics['self_certainty'] > 0.7) {
            $predictions['medium_term'][] = [
                'type' => 'identity_consolidation',
                'confidence' => 0.75,
                'description' => 'User likely to enter consolidation phase with stronger style identity'
            ];
        }

        if ($metrics['exploration_breadth'] < 0.3) {
            $predictions['risks'][] = [
                'type' => 'style_stagnation',
                'severity' => 'medium',
                'description' => 'User may be at risk of style stagnation'
            ];
        }

        if ($metrics['confidence_growth'] < 0.2) {
            $predictions['risks'][] = [
                'type' => 'style_anxiety',
                'severity' => 'high',
                'description' => 'User may be experiencing style-related anxiety'
            ];
        }

        if ($metrics['exploration_breadth'] > 0.5 && $metrics['identity_stability'] > 0.4) {
            $predictions['opportunities'][] = [
                'type' => 'style_expansion',
                'potential' => 'high',
                'description' => 'Excellent opportunity to introduce complementary style elements'
            ];
        }

        $this->evolutionData['predictions'] = $predictions;
        return $predictions;
    }

    private function generateRecommendations(): array
    {
        $recommendations = [
            'immediate' => [],
            'strategic' => [],
            'personalization' => []
        ];

        $metrics = $this->evolutionData['evolution_metrics'];
        $stage = $this->evolutionData['current_stage'];
        $predictions = $this->evolutionData['predictions'];

        if ($stage === self::EVOLUTION_STAGE_DISCOVERY) {
            $recommendations['immediate'][] = [
                'type' => 'guided_exploration',
                'priority' => 'high',
                'description' => 'Provide curated style suggestions to help user discover preferences'
            ];
        }

        if ($stage === self::EVOLUTION_STAGE_EXPERIMENTATION) {
            $recommendations['immediate'][] = [
                'type' => 'safe_experimentation',
                'priority' => 'high',
                'description' => 'Offer low-risk style experiments to build confidence'
            ];
        }

        if ($stage === self::EVOLUTION_STAGE_CONSOLIDATION) {
            $recommendations['immediate'][] = [
                'type' => 'wardrobe_integration',
                'priority' => 'high',
                'description' => 'Focus on integrating new pieces with existing wardrobe'
            ];
        }

        if ($stage === self::EVOLUTION_STAGE_MASTERY) {
            $recommendations['immediate'][] = [
                'type' => 'signature_style',
                'priority' => 'medium',
                'description' => 'Help user develop and refine signature style elements'
            ];
        }

        if (!empty($predictions['risks'])) {
            foreach ($predictions['risks'] as $risk) {
                if ($risk['type'] === 'style_stagnation') {
                    $recommendations['strategic'][] = [
                        'type' => 'stagnation_prevention',
                        'trigger' => 'low_exploration',
                        'action' => 'Introduce gentle style prompts'
                    ];
                }
                if ($risk['type'] === 'style_anxiety') {
                    $recommendations['strategic'][] = [
                        'type' => 'confidence_building',
                        'trigger' => 'low_confidence',
                        'action' => 'Provide positive reinforcement and safe choices'
                    ];
                }
            }
        }

        if (!empty($predictions['opportunities'])) {
            foreach ($predictions['opportunities'] as $opportunity) {
                if ($opportunity['type'] === 'style_expansion') {
                    $recommendations['personalization'][] = [
                        'type' => 'complementary_styles',
                        'confidence' => $opportunity['potential'],
                        'description' => 'Recommend complementary style elements that align with current preferences'
                    ];
                }
            }
        }

        return $recommendations;
    }

    private function logEvolutionCycle(array $cycle): void
    {
        $this->evolutionData['evolution_log'][] = [
            'cycle_id' => $cycle['cycle_id'],
            'timestamp' => $cycle['timestamp'],
            'stage' => $this->evolutionData['current_stage'],
            'metrics' => $this->evolutionData['evolution_metrics'],
            'key_insights' => $this->extractKeyInsights($cycle)
        ];

        if (count($this->evolutionData['evolution_log']) > 100) {
            array_shift($this->evolutionData['evolution_log']);
        }
    }

    private function extractKeyInsights(array $cycle): array
    {
        $insights = [];

        if (!empty($cycle['analyses']['style_shifts']) && $cycle['analyses']['style_shifts']['detected']) {
            $insights[] = 'Style shift detected';
        }

        if ($cycle['analyses']['emotional_signals']['sentiment'] > 0.7) {
            $insights[] = 'Positive sentiment detected';
        }

        if ($cycle['analyses']['behavioral_patterns']['exploration_level'] > 0.6) {
            $insights[] = 'High exploration behavior';
        }

        return $insights;
    }

    private function checkStageTransition(): void
    {
        $metrics = $this->evolutionData['evolution_metrics'];
        $currentStage = $this->evolutionData['current_stage'];
        $newStage = $currentStage;

        $stageCriteria = [
            self::EVOLUTION_STAGE_DISCOVERY => [
                'min_self_certainty' => 0,
                'max_self_certainty' => 0.4,
                'min_exploration' => 0.3
            ],
            self::EVOLUTION_STAGE_EXPERIMENTATION => [
                'min_self_certainty' => 0.3,
                'max_self_certainty' => 0.6,
                'min_exploration' => 0.4
            ],
            self::EVOLUTION_STAGE_CONSOLIDATION => [
                'min_self_certainty' => 0.5,
                'max_self_certainty' => 0.8,
                'max_exploration' => 0.6
            ],
            self::EVOLUTION_STAGE_MASTERY => [
                'min_self_certainty' => 0.7,
                'min_stability' => 0.6
            ]
        ];

        if ($currentStage === self::EVOLUTION_STAGE_DISCOVERY && 
            $metrics['self_certainty'] >= 0.4 && 
            $metrics['exploration_breadth'] >= 0.4) {
            $newStage = self::EVOLUTION_STAGE_EXPERIMENTATION;
        }

        if ($currentStage === self::EVOLUTION_STAGE_EXPERIMENTATION && 
            $metrics['self_certainty'] >= 0.6 && 
            $metrics['style_coherence'] >= 0.5) {
            $newStage = self::EVOLUTION_STAGE_CONSOLIDATION;
        }

        if ($currentStage === self::EVOLUTION_STAGE_CONSOLIDATION && 
            $metrics['self_certainty'] >= 0.8 && 
            $metrics['identity_stability'] >= 0.7) {
            $newStage = self::EVOLUTION_STAGE_MASTERY;
        }

        if ($newStage !== $currentStage) {
            $this->transitionToStage($newStage);
        }
    }

    private function transitionToStage(string $newStage): void
    {
        $oldStage = $this->evolutionData['current_stage'];
        
        end($this->evolutionData['stage_history']);
        $lastStage = &$this->evolutionData['stage_history'][key($this->evolutionData['stage_history'])];
        $lastStage['exited_at'] = time();
        $lastStage['duration_days'] = ceil(($lastStage['exited_at'] - $lastStage['entered_at']) / 86400);

        $this->evolutionData['stage_history'][] = [
            'stage' => $newStage,
            'entered_at' => time(),
            'duration_days' => 0
        ];

        $this->evolutionData['current_stage'] = $newStage;

        $this->recordCriticalMoment('stage_transition', [
            'from' => $oldStage,
            'to' => $newStage
        ]);

        $this->evolutionData['updated_at'] = time();
    }

    private function recordCriticalMoment(string $type, array $data): void
    {
        $this->evolutionData['critical_moments'][] = [
            'moment_id' => uniqid('critical_moment_', true),
            'type' => $type,
            'data' => $data,
            'timestamp' => time()
        ];

        if (count($this->evolutionData['critical_moments']) > 100) {
            array_shift($this->evolutionData['critical_moments']);
        }
    }

    private function recordChangePattern(string $changeType, array $data): void
    {
        $this->evolutionData['change_patterns'][] = [
            'pattern_id' => uniqid('change_pattern_', true),
            'type' => $changeType,
            'data' => $data,
            'timestamp' => time()
        ];

        if (count($this->evolutionData['change_patterns']) > 200) {
            array_shift($this->evolutionData['change_patterns']);
        }
    }

    public function getEvolutionReport(): array
    {
        return [
            'user_id' => $this->userId,
            'current_stage' => $this->evolutionData['current_stage'],
            'stage_history' => $this->evolutionData['stage_history'],
            'current_metrics' => $this->evolutionData['evolution_metrics'],
            'recent_cycles' => array_slice(array_reverse($this->evolutionData['evolution_log']), 0, 10),
            'critical_moments' => array_slice($this->evolutionData['critical_moments'], -10),
            'predictions' => $this->evolutionData['predictions'],
            'recommendations' => $this->generateRecommendations()
        ];
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'evolution' => $this->evolutionData,
            'report' => $this->getEvolutionReport()
        ];
    }
}

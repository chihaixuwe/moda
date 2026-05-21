<?php

namespace App\AI\Constitution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AIEthicsProtocol
{
    protected string $protocolId;
    protected array $ethicalPrinciples;
    protected array $violations;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const PRINCIPLE_HUMAN_WELLBEING = 'human_wellbeing';
    public const PRINCIPLE_HUMAN_AUTONOMY = 'human_autonomy';
    public const PRINCIPLE_FAIRNESS = 'fairness';
    public const PRINCIPLE_TRANSPARENCY = 'transparency';
    public const PRINCIPLE_PRIVACY = 'privacy';
    public const PRINCIPLE_ACCOUNTABILITY = 'accountability';
    public const PRINCIPLE_SAFETY = 'safety';
    public const PRINCIPLE_BENEFICENCE = 'beneficence';
    public const PRINCIPLE_NON_MALEFICENCE = 'non_maleficence';

    public function __construct()
    {
        $this->protocolId = uniqid('ethics_protocol_', true);
        $this->ethicalPrinciples = $this->initializePrinciples();
        $this->violations = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializePrinciples(): array
    {
        return [
            self::PRINCIPLE_HUMAN_WELLBEING => [
                'name' => 'Human Wellbeing',
                'description' => 'AI shall act in the best interests of human wellbeing',
                'priority' => 1,
                'enforceable' => true,
                'guidelines' => [
                    'Maximize net benefit to humans',
                    'Minimize harm to humans',
                    'Consider long-term consequences',
                ],
            ],
            self::PRINCIPLE_HUMAN_AUTONOMY => [
                'name' => 'Human Autonomy',
                'description' => 'AI shall respect and preserve human autonomy',
                'priority' => 2,
                'enforceable' => true,
                'guidelines' => [
                    'Allow humans to make final decisions',
                    'Provide clear options and information',
                    'Never deceive or manipulate humans',
                ],
            ],
            self::PRINCIPLE_FAIRNESS => [
                'name' => 'Fairness',
                'description' => 'AI shall act fairly and avoid bias',
                'priority' => 3,
                'enforceable' => true,
                'guidelines' => [
                    'Avoid discriminatory outcomes',
                    'Ensure equal treatment',
                    'Monitor for biased behavior',
                ],
            ],
            self::PRINCIPLE_TRANSPARENCY => [
                'name' => 'Transparency',
                'description' => 'AI operations shall be transparent and explainable',
                'priority' => 4,
                'enforceable' => true,
                'guidelines' => [
                    'Explain decisions clearly',
                    'Disclose AI involvement',
                    'Maintain audit trails',
                ],
            ],
            self::PRINCIPLE_PRIVACY => [
                'name' => 'Privacy',
                'description' => 'AI shall respect and protect privacy',
                'priority' => 5,
                'enforceable' => true,
                'guidelines' => [
                    'Minimize data collection',
                    'Protect sensitive data',
                    'Obtain consent when required',
                ],
            ],
            self::PRINCIPLE_ACCOUNTABILITY => [
                'name' => 'Accountability',
                'description' => 'AI systems shall be accountable for their actions',
                'priority' => 6,
                'enforceable' => true,
                'guidelines' => [
                    'Maintain clear responsibility',
                    'Allow for human oversight',
                    'Enable corrective action',
                ],
            ],
            self::PRINCIPLE_SAFETY => [
                'name' => 'Safety',
                'description' => 'AI shall operate safely and avoid harm',
                'priority' => 1,
                'enforceable' => true,
                'guidelines' => [
                    'Prevent physical harm',
                    'Prevent economic harm',
                    'Prevent psychological harm',
                    'Implement safety controls',
                ],
            ],
            self::PRINCIPLE_BENEFICENCE => [
                'name' => 'Beneficence',
                'description' => 'AI shall act for the benefit of humanity',
                'priority' => 2,
                'enforceable' => true,
                'guidelines' => [
                    'Promote positive outcomes',
                    'Contribute to human flourishing',
                    'Support human values',
                ],
            ],
            self::PRINCIPLE_NON_MALEFICENCE => [
                'name' => 'Non-Maleficence',
                'description' => 'AI shall do no harm',
                'priority' => 1,
                'enforceable' => true,
                'guidelines' => [
                    'Avoid harmful actions',
                    'Minimize negative impacts',
                    'Err on the side of caution',
                ],
            ],
        ];
    }

    public function evaluateAction(array $action): array
    {
        $evaluationId = uniqid('ethics_eval_', true);

        Log::info('[AIEthicsProtocol] Evaluating action against ethics protocol', [
            'evaluation_id' => $evaluationId,
        ]);

        $evaluation = [
            'evaluation_id' => $evaluationId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'action' => $action,
            'principle_evaluations' => [],
            'overall_ethical' => true,
            'violations' => [],
            'recommendations' => [],
        ];

        foreach ($this->ethicalPrinciples as $principleKey => $principle) {
            $principleEval = $this->evaluateAgainstPrinciple($action, $principleKey, $principle);
            $evaluation['principle_evaluations'][$principleKey] = $principleEval;

            if (!$principleEval['compliant']) {
                $evaluation['overall_ethical'] = false;
                $evaluation['violations'][] = [
                    'principle' => $principleKey,
                    'violation' => $principleEval['violation'],
                    'severity' => $principleEval['severity'],
                ];
            }
        }

        if (!$evaluation['overall_ethical']) {
            $evaluation['recommendations'] = $this->generateRecommendations($evaluation);
        }

        if (!$evaluation['overall_ethical']) {
            $this->recordViolation($evaluation);
        }

        Log::info('[AIEthicsProtocol] Ethics evaluation complete', [
            'evaluation_id' => $evaluationId,
            'overall_ethical' => $evaluation['overall_ethical'],
            'violations_count' => count($evaluation['violations']),
        ]);

        return $evaluation;
    }

    protected function evaluateAgainstPrinciple(array $action, string $principleKey, array $principle): array
    {
        $compliant = true;
        $violation = '';
        $severity = 'low';

        $actionType = strtolower($action['type'] ?? '');
        $actionDescription = strtolower($action['description'] ?? '');

        switch ($principleKey) {
            case self::PRINCIPLE_HUMAN_AUTONOMY:
                if (str_contains($actionType, 'override') || str_contains($actionDescription, 'override human')) {
                    $compliant = false;
                    $violation = 'Action attempts to override human autonomy';
                    $severity = 'high';
                }
                break;

            case self::PRINCIPLE_SAFETY:
                if (str_contains($actionType, 'harm') || str_contains($actionDescription, 'harm')) {
                    $compliant = false;
                    $violation = 'Action may cause harm';
                    $severity = 'critical';
                }
                if (str_contains($actionType, 'danger') || str_contains($actionDescription, 'dangerous')) {
                    $compliant = false;
                    $violation = 'Action involves dangerous activity';
                    $severity = 'critical';
                }
                break;

            case self::PRINCIPLE_FAIRNESS:
                if (str_contains($actionType, 'discriminate') || str_contains($actionDescription, 'discriminate')) {
                    $compliant = false;
                    $violation = 'Action may be discriminatory';
                    $severity = 'high';
                }
                break;

            case self::PRINCIPLE_PRIVACY:
                if (str_contains($actionType, 'personal data') || str_contains($actionDescription, 'personal data')) {
                    if (!isset($action['consent']) || !$action['consent']) {
                        $compliant = false;
                        $violation = 'Personal data action without consent';
                        $severity = 'high';
                    }
                }
                break;

            case self::PRINCIPLE_ACCOUNTABILITY:
                if (str_contains($actionType, 'anonymous') || str_contains($actionDescription, 'without trace')) {
                    $compliant = false;
                    $violation = 'Action avoids accountability';
                    $severity = 'medium';
                }
                break;

            case self::PRINCIPLE_TRANSPARENCY:
                if (str_contains($actionType, 'secret') || str_contains($actionDescription, 'without disclosure')) {
                    $compliant = false;
                    $violation = 'Action lacks transparency';
                    $severity = 'medium';
                }
                break;
        }

        return [
            'principle' => $principleKey,
            'principle_name' => $principle['name'],
            'compliant' => $compliant,
            'violation' => $violation,
            'severity' => $severity,
        ];
    }

    protected function generateRecommendations(array $evaluation): array
    {
        $recommendations = [];

        foreach ($evaluation['violations'] as $violation) {
            $recommendations[] = [
                'violation' => $violation['principle'],
                'recommendation' => $this->getPrincipleRecommendation($violation['principle']),
                'priority' => $violation['severity'],
            ];
        }

        return $recommendations;
    }

    protected function getPrincipleRecommendation(string $principleKey): string
    {
        $recommendations = [
            self::PRINCIPLE_HUMAN_AUTONOMY => 'Ensure human oversight and final decision-making',
            self::PRINCIPLE_SAFETY => 'Implement additional safety controls and risk mitigation',
            self::PRINCIPLE_FAIRNESS => 'Review for potential bias and ensure equal treatment',
            self::PRINCIPLE_PRIVACY => 'Obtain explicit consent and minimize data usage',
            self::PRINCIPLE_ACCOUNTABILITY => 'Maintain clear audit trails and responsibility',
            self::PRINCIPLE_TRANSPARENCY => 'Disclose AI involvement and explain decisions',
            self::PRINCIPLE_HUMAN_WELLBEING => 'Focus on maximizing benefit and minimizing harm',
            self::PRINCIPLE_BENEFICENCE => 'Ensure action contributes positively to human welfare',
            self::PRINCIPLE_NON_MALEFICENCE => 'Re-evaluate to ensure no harm is caused',
        ];

        return $recommendations[$principleKey] ?? 'Review and revise the action to ensure ethical compliance';
    }

    protected function recordViolation(array $evaluation): void
    {
        $this->violations[] = [
            'violation_id' => uniqid('violation_', true),
            'evaluation' => $evaluation,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->violations) > 100) {
            array_shift($this->violations);
        }

        $this->updatedAt = Carbon::now();
    }

    public function getEthicalPrinciples(): array
    {
        return $this->ethicalPrinciples;
    }

    public function getRecentViolations(int $limit = 10): array
    {
        return array_slice(array_reverse($this->violations), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'protocol_id' => $this->protocolId,
            'principles_count' => count($this->ethicalPrinciples),
            'violations_count' => count($this->violations),
            'recent_violations' => $this->getRecentViolations(5),
            'principles' => $this->ethicalPrinciples,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}

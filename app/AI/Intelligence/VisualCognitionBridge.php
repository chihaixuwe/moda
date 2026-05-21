<?php

namespace App\AI\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VisualCognitionBridge
{
    protected string $bridgeId;
    protected array $config;
    protected array $analysisHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->bridgeId = uniqid('visual_cognition_', true);
        $this->config = array_merge([
            'vision_api' => 'mock',
            'model' => 'gpt-4o',
            'timeout' => 60,
            'enable_mock' => true,
        ], $config);
        $this->analysisHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getBridgeId(): string
    {
        return $this->bridgeId;
    }

    public function analyzeImage(string $imageUrl, array $options = []): array
    {
        Log::info("[VisualCognitionBridge] Analyzing image", [
            'bridge_id' => $this->bridgeId,
            'image_url' => $imageUrl,
        ]);

        if ($this->config['enable_mock']) {
            return $this->analyzeMockImage($imageUrl, $options);
        }

        $result = [
            'analysis_id' => uniqid('analysis_', true),
            'image_url' => $imageUrl,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'success' => false,
            'data' => null,
            'error' => null,
        ];

        try {
            $analysis = $this->callVisionApi($imageUrl, $options);
            $result['success'] = true;
            $result['data'] = $analysis;
        } catch (\Exception $e) {
            $result['error'] = $e->getMessage();
        }

        $this->analysisHistory[] = $result;
        $this->updatedAt = Carbon::now();

        return $result;
    }

    protected function analyzeMockImage(string $imageUrl, array $options = []): array
    {
        $fabrics = ['heavy_cotton', 'denim', 'corduroy', 'twill', 'canvas', 'fleece', 'linen', 'knit'];
        $colors = ['maillard_brown', 'dusty_pink', 'sage_green', 'navy_blue', 'charcoal_gray', 'cream_white', 'burgundy_red', 'mustard_yellow'];
        $silhouettes = ['oversized', 'boxy', 'relaxed', 'drop_shoulder', 'dropped_waist', 'wide_leg', 'straight', 'tailored'];
        $finishes = ['washed_vintage', 'distressed', 'patched', 'embroidered', 'printed', 'dye_effect', 'stone_wash', 'garment_dye'];
        $weights = ['light', 'medium', 'heavy', 'extra_heavy'];

        $result = [
            'analysis_id' => uniqid('analysis_', true),
            'image_url' => $imageUrl,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'success' => true,
            'model' => 'mock_vision',
            'data' => [
                'fabric' => $fabrics[array_rand($fabrics)],
                'color' => $colors[array_rand($colors)],
                'silhouette' => $silhouettes[array_rand($silhouettes)],
                'finish' => $finishes[array_rand($finishes)],
                'weight' => $weights[array_rand($weights)],
                'weight_gsm' => mt_rand(180, 450),
                'confidence' => mt_rand(75, 95) / 100,
                'details' => [
                    'neckline' => ['crew', 'v-neck', 'hooded', 'collared'][array_rand(['crew', 'v-neck', 'hooded', 'collared'])],
                    'sleeve' => ['long', 'short', 'raglan', 'drop'][array_rand(['long', 'short', 'raglan', 'drop'])],
                    'fit' => ['loose', 'regular', 'slim', 'oversized'][array_rand(['loose', 'regular', 'slim', 'oversized'])],
                ],
                'style_tags' => $this->generateStyleTags(),
            ],
            'source' => 'mock',
        ];

        $this->analysisHistory[] = $result;
        $this->updatedAt = Carbon::now();

        return $result;
    }

    protected function generateStyleTags(): array
    {
        $allTags = [
            'streetwear', 'vintage', 'workwear', 'minimalist',
            'athleisure', 'retro_90s', 'utilitarian', 'normcore',
            'oversized', 'boxy', 'relaxed', 'tailored',
        ];

        $tagCount = mt_rand(2, 5);
        $tags = [];

        for ($i = 0; $i < $tagCount; $i++) {
            $tag = $allTags[array_rand($allTags)];
            if (!in_array($tag, $tags)) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    protected function callVisionApi(string $imageUrl, array $options = []): array
    {
        $apiUrl = $this->config['vision_api'] === 'claude' 
            ? 'https://api.anthropic.com/v1/messages'
            : 'https://api.openai.com/v1/chat/completions';

        $response = Http::timeout($this->config['timeout'])
            ->withHeaders([
                'Authorization' => 'Bearer ' . ($this->config['api_key'] ?? ''),
                'Content-Type' => 'application/json',
            ])
            ->post($apiUrl, [
                'model' => $this->config['model'],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'image_url',
                                'image_url' => ['url' => $imageUrl],
                            ],
                            [
                                'type' => 'text',
                                'text' => 'Analyze this clothing image. Extract: fabric, color, silhouette, finish, weight (gsm), and style tags. Return JSON.',
                            ],
                        ],
                    ],
                ],
            ]);

        if (!$response->successful()) {
            throw new \Exception("Vision API failed: {$response->status()}");
        }

        return $response->json();
    }

    public function getAnalysisHistory(): array
    {
        return $this->analysisHistory;
    }

    public function toArray(): array
    {
        return [
            'bridge_id' => $this->bridgeId,
            'config' => $this->config,
            'analysis_count' => count($this->analysisHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Visual Cognition Bridge】\n";
        $text .= "Bridge ID: {$this->bridgeId}\n";
        $text .= "Vision API: {$this->config['vision_api']}\n";
        $text .= "Model: {$this->config['model']}\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Analysis Count: " . count($this->analysisHistory) . "\n";
        $text .= "👗 Purpose: Vision API bridge - deconstructs sample/street photos into fabric, color, silhouette, finish (heavy cotton, dusty pink, drop shoulder, washed vintage)\n";

        return $text;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FashionAIController extends BaseController
{
    /**
     * Generate fashion analysis using GPT-4o
     */
    public function generate(Request $request)
    {
        $request->validate([
            'image' => 'required|string',
            'prompt' => 'required|string',
        ]);

        try {
            // Build the prompt for GPT-4o
            $systemPrompt = "You are a Vogue editor and fashion design expert. Analyze fashion images and provide professional styling advice.";
            
            $userPrompt = "Analyze this image: {$request->image}\n\nInstruction: {$request->prompt}\n\nProvide analysis with: Silhouette, Material, Styling, Caption.";

            // Get API key
            $apiKey = config('services.openai.api_key') ?? env('OPENAI_API_KEY');
            
            if (!$apiKey) {
                Log::warning('OPENAI_API_KEY not configured');
                return response()->json([
                    'success' => false,
                    'error' => 'OpenAI API key not configured',
                ], 500);
            }

            // Call OpenAI API
            $client = \OpenAI::client($apiKey);
            
            $result = $client->chat()->create([
                'model' => 'gpt-4o',
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.7,
                'max_tokens' => 1000,
            ]);

            return response()->json([
                'success' => true,
                'reply' => $result->choices[0]->message->content,
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            Log::error('Fashion AI Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get fashion gallery images
     */
    public function getImages()
    {
        $images = [
            ['id' => 1, 'url' => '/images/fashion/1.jpg', 'size' => 'large', 'title' => 'Minimalist Elegance'],
            ['id' => 2, 'url' => '/images/fashion/2.jpg', 'size' => 'small', 'title' => 'Urban Chic'],
            ['id' => 3, 'url' => '/images/fashion/3.jpg', 'size' => 'large', 'title' => 'Haute Couture'],
            ['id' => 4, 'url' => '/images/fashion/4.jpg', 'size' => 'small', 'title' => 'Classic Monochrome'],
            ['id' => 5, 'url' => '/images/fashion/5.jpg', 'size' => 'large', 'title' => 'Contemporary Design'],
        ];

        return response()->json([
            'success' => true,
            'images' => $images,
        ]);
    }
}

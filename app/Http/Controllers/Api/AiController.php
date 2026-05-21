<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Generation;
use App\Models\AiTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    public function chat(Request $request)
    {
        $request->validate(['message' => 'required|string']);
        $message = $request->input('message');

        // If OPENAI_API_KEY present, call OpenAI Chat Completion as an example
        $apiKey = env('OPENAI_API_KEY');
        if ($apiKey) {
            try {
                $resp = Http::withToken($apiKey)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                    'messages' => [[ 'role' => 'user', 'content' => $message ]],
                    'max_tokens' => 512,
                ]);

                $json = $resp->json();
                $reply = $json['choices'][0]['message']['content'] ?? $json['choices'][0]['text'] ?? null;
                return response()->json(['ok' => true, 'reply' => $reply]);
            } catch (\Exception $e) {
                return response()->json(['ok' => false, 'message' => 'AI provider error', 'detail' => $e->getMessage()], 500);
            }
        }

        // Fallback: simple echo
        return response()->json(['ok' => true, 'reply' => "Echo: {$message}"]);
    }

    public function fashion(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string',
            'image' => 'nullable|string'
        ]);

        $image = $request->input('image');
        $prompt = $request->input('prompt');
        $apiKey = env('OPENAI_API_KEY');

        if ($apiKey) {
            try {
                $message = "You are a Vogue editor. Analyze this image: {$image}. Instruction: {$prompt}. Output: Silhouette, Material, Styling, Caption.";
                $resp = Http::withToken($apiKey)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                    'messages' => [[ 'role' => 'user', 'content' => $message ]],
                    'max_tokens' => 512,
                ]);

                $json = $resp->json();
                $reply = $json['choices'][0]['message']['content'] ?? $json['choices'][0]['text'] ?? '';
                return response()->json(['ok' => true, 'reply' => $reply]);
            } catch (\Exception $e) {
                return response()->json(['ok' => false, 'message' => 'AI provider error', 'detail' => $e->getMessage()], 500);
            }
        }

        $fallback = "Image: {$image}\nPrompt: {$prompt}\nAnalysis: A black-and-white editorial fashion breakdown with silhouettes, materials, styling and caption.";
        return response()->json(['ok' => true, 'reply' => $fallback]);
    }

    public function generate(Request $request)
    {
        $request->validate(['prompt' => 'required|string']);
        $prompt = $request->input('prompt');

        $gen = Generation::create([
            'user_id' => $request->user()?->id,
            'prompt' => $prompt,
            'engine' => $request->input('engine', 'sdxl'),
            'status' => 'pending',
        ]);

        // Note: should dispatch job to generation queue; for now return stub
        return response()->json(['ok' => true, 'generation' => $gen]);
    }
}

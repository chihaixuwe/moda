<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\StreamedResponse;
use Illuminate\Support\Facades\Log;
use App\Extensions\AiFashion\System\Runtime\CopilotRuntimeService;
use App\Extensions\AiFashion\System\Runtime\RuntimeEventQueue;

class CopilotController extends Controller
{
    protected CopilotRuntimeService $copilotRuntime;
    protected RuntimeEventQueue $eventQueue;

    public function __construct(
        CopilotRuntimeService $copilotRuntime,
        RuntimeEventQueue $eventQueue
    ) {
        $this->copilotRuntime = $copilotRuntime;
        $this->eventQueue = $eventQueue;
    }

    public function chat(Request $request): JsonResponse
    {
        try {
            $message = $request->input('message', '');
            $conversationId = $request->input('conversation_id', uniqid('conv_'));
            $userId = $request->user()?->id ?? $request->input('user_id', 'anonymous');

            if (empty($message)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Message is required',
                ], 400);
            }

            $meta = [
                'conversation_id' => $conversationId,
                'user_id' => $userId,
                'context' => $request->input('context', []),
                'timestamp' => now()->toIso8601String(),
            ];

            $result = $this->copilotRuntime->handle($message, $meta);

            return response()->json([
                'success' => true,
                'data' => $result,
                'conversation_id' => $conversationId,
            ]);
        } catch (\Throwable $e) {
            Log::error('[CopilotController] Error in chat', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Internal server error',
            ], 500);
        }
    }

    public function stream(Request $request): StreamedResponse
    {
        $conversationId = $request->input('conversation_id', '');
        $lastId = $request->input('last_id', 0);

        return new StreamedResponse(function () use ($conversationId, $lastId) {

            if (ob_get_level()) {
                ob_end_clean();
            }
            @ob_implicit_flush(1);

            $heartbeat = time();

            while (true) {
                try {
                    $events = $this->eventQueue->pull($conversationId, $lastId);

                    foreach ($events as $idx => $event) {
                        echo "data: " . json_encode($event) . "\n\n";
                        $lastId = $idx;
                    }

                    if (time() - $heartbeat > 30) {
                        echo ": heartbeat\n\n";
                        $heartbeat = time();
                    }

                    if (connection_aborted()) {
                        break;
                    }

                    usleep(100000);

                } catch (\Throwable $e) {
                    Log::error('[CopilotController] Stream error', [
                        'error' => $e->getMessage(),
                    ]);

                    echo "event: error\ndata: " . json_encode([
                        'error' => $e->getMessage()
                    ]) . "\n\n";

                    break;
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Runtime\RuntimeGateway;
use App\Runtime\RuntimeService;

/**
 * RuntimeGatewayController - 统一的 Runtime API 端点
 *
 * Open WebUI ↓ API ↓ RuntimeGateway ↓ Runtime Core ↓ Laravel ERP
 *
 * 这是唯一的 AI Runtime 入口！
 */
class RuntimeGatewayController extends Controller
{
    protected RuntimeGateway $gateway;
    protected RuntimeService $runtime;

    public function __construct(RuntimeGateway $gateway, RuntimeService $runtime)
    {
        $this->gateway = $gateway;
        $this->runtime = $runtime;
    }

    /**
     * 统一的 Runtime 请求处理端点
     *
     * POST /api/runtime
     *
     * 请求格式：
     * {
     *   "intent": "chat.general",
     *   "payload": { "message": "Hello" },
     *   "meta": { "conversation_id": "xxx" }
     * }
     */
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'intent' => 'required|string',
            'payload' => 'array',
            'meta' => 'array',
        ]);

        $result = $this->gateway->handle([
            'intent' => $validated['intent'],
            'payload' => $validated['payload'] ?? [],
            'meta' => $validated['meta'] ?? [],
        ]);

        return response()->json($result);
    }

    /**
     * 获取 Runtime 状态
     *
     * GET /api/runtime/status
     */
    public function status()
    {
        return response()->json($this->gateway->getStatus());
    }

    /**
     * SSE 事件流端点
     *
     * GET /api/runtime/stream
     */
    public function stream(Request $request)
    {
        $conversationId = $request->query('conversation_id', 'default');
        $lastId = (int) $request->query('last_id', 0);

        $events = $this->gateway->getEventStream($conversationId, $lastId);

        return response()->stream(function () use ($events) {
            foreach ($events as $event) {
                echo "data: " . json_encode($event) . "\n\n";
                ob_flush();
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * 发布事件到 Runtime
     *
     * POST /api/runtime/event
     */
    public function publishEvent(Request $request)
    {
        $event = $request->validate([
            'type' => 'required|string',
            'payload' => 'array',
        ]);

        $this->gateway->publishEvent($event);

        return response()->json(['status' => 'published']);
    }

    /**
     * Copilot 聊天端点（兼容旧接口）
     *
     * POST /api/fashion/copilot
     */
    public function copilot(Request $request)
    {
        $message = $request->input('message', '');
        $meta = $request->input('meta', []);

        $result = $this->runtime->handleCopilot($message, $meta);

        return response()->json($result);
    }

    /**
     * Runtime 流端点（兼容旧接口）
     *
     * GET /api/fashion/runtime/stream
     */
    public function runtimeStream(Request $request)
    {
        return $this->stream($request);
    }
}

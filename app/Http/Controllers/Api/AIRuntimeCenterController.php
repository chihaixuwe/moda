<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\AI\Infrastructure\AIProviderManager;
use App\AI\Runtime\AIRuntimeManager;
use App\AI\Hooks\AIHookRegistry;
use App\Models\AITask;
use App\Models\AIActionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

use App\Models\AIProvider;
use App\Models\AIRuntimeTask;
use App\Models\AIRuntimeLog;
use App\Models\AIHook;
use App\Models\AIAutomationJob;
use App\Models\AIUnifiedMemory;
use App\Models\AIContextSession;

class AIRuntimeCenterController extends Controller
{
    public function index()
    {
        try {
            return response()->json([
                'providers' => $this->getProviders(),
                'runtime' => $this->getRuntimeStatus(),
                'automation' => $this->getAutomationModules(),
                'commerce' => $this->getCommerceAIModules(),
                'hooks' => $this->getHooks(),
                'logs' => $this->getLogs(),
                'context' => $this->getContext(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Database connection failed or tables missing. Please run migrations.',
                'message' => $e->getMessage(),
                'providers' => [],
                'runtime' => ['status' => 'error'],
                'automation' => [],
                'commerce' => [],
                'hooks' => [],
                'logs' => [],
            ], 200); // Keep 200 so UI can handle it gracefully
        }
    }

    protected function getProviders()
    {
        return AIProvider::with('health')->get();
    }

    protected function getRuntimeStatus()
    {
        $activeTasks = AIRuntimeTask::where('status', 'running')->count();
        $totalTasks = AIRuntimeTask::count();
        $lastTask = AIRuntimeTask::latest()->first();

        return [
            'status' => $activeTasks > 0 ? 'running' : 'idle',
            'agents' => 12, // Placeholder for registered agents
            'workflows' => 5,
            'queue_size' => AIRuntimeTask::where('status', 'pending')->count(),
            'last_execution' => $lastTask ? $lastTask->created_at->toDateTimeString() : null,
            'total_tasks' => $totalTasks
        ];
    }

    protected function getAutomationModules()
    {
        return AIAutomationJob::all();
    }

    protected function getCommerceAIModules()
    {
        // Commerce modules can be filtered from automation jobs or a separate flag
        return AIAutomationJob::where('type', 'commerce')->get();
    }

    protected function getHooks()
    {
        return AIHook::all();
    }

    protected function getLogs()
    {
        return AIRuntimeLog::latest()->limit(50)->get();
    }

    protected function getContext()
    {
        return AIContextSession::latest()->first();
    }

    public function updateContext(Request $request)
    {
        AIContextSession::updateOrCreate(
            ['user_id' => auth()->id() ?? 1],
            [
                'current_page' => $request->current_page,
                'current_module' => $request->current_module,
                'selected_rows' => $request->selected_rows,
                'filters' => $request->filters,
                'current_entity' => $request->current_entity,
            ]
        );
        return response()->json(['success' => true]);
    }

    public function execute(Request $request)
    {
        $action = $request->action;
        $payload = $request->payload;
        $context = $request->context;

        // Log the attempt
        $log = AIRuntimeLog::create([
            'prompt' => $payload['prompt'] ?? "Executing $action",
            'execution_detail' => json_encode(['action' => $action, 'payload' => $payload, 'context' => $context]),
        ]);

        // Integration with OpenClaw logic (Mocked for now)
        // In reality, this would call the OpenClaw service
        $message = "AI is processing your request for " . ($context['page'] ?? 'current page') . "...";
        
        return response()->json([
            'success' => true,
            'message' => $message,
            'log_id' => $log->id
        ]);
    }

    public function toggleProvider(Request $request, $id)
    {
        $provider = AIProvider::findOrFail($id);
        $provider->enabled = $request->enabled;
        $provider->save();
        return response()->json(['success' => true]);
    }

    public function updateProviderConfig(Request $request, $id)
    {
        $provider = AIProvider::findOrFail($id);
        $provider->update($request->only(['host', 'api_key', 'model', 'paused']));
        return response()->json(['success' => true]);
    }

    public function toggleHook(Request $request, $id)
    {
        $hook = AIHook::findOrFail($id);
        $hook->enabled = $request->enabled;
        $hook->save();
        return response()->json(['success' => true]);
    }
}

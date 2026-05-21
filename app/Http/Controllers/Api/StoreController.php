<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiTask;
use App\Runtime\EventBus;
use App\Runtime\RuntimeService;
use App\Runtime\WorkflowEngine;
use App\Runtime\AgentRuntime;
use App\Runtime\DecisionRuntime;
use App\Runtime\ReplayRuntime;
use App\Runtime\TraceRuntime;
use App\Runtime\EvolutionRuntime;
use App\Runtime\StreamRuntime;
use App\Memory\MemoryEngine;
use App\Memory\MemoryStore;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    protected function runtimeService(): RuntimeService
    {
        $events = new EventBus();
        return new RuntimeService(
            $events,
            new WorkflowEngine($events),
            new AgentRuntime($events),
            new DecisionRuntime($events),
            new ReplayRuntime($events),
            new TraceRuntime($events),
            new EvolutionRuntime($events),
            new StreamRuntime($events),
            new MemoryEngine(new MemoryStore())
        );
    }

    public function create(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'prompt' => 'required|string',
        ]);

        $payload = [
            'name' => $request->input('name'),
            'prompt' => $request->input('prompt'),
            'owner_id' => $request->user()?->id,
        ];

        $task = AiTask::create([
            'user_id' => $request->user()?->id,
            'type' => 'store_creation',
            'payload' => $payload,
            'status' => 'queued',
        ]);

        $store = $this->runtimeService()->generateStore($payload);

        return response()->json([
            'ok' => true,
            'task_id' => $task->id,
            'store' => $store,
        ]);
    }
}

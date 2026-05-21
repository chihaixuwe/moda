<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiTask;
use App\Runtime\DecisionRuntime;
use App\Runtime\EventBus;
use App\Runtime\WorkflowEngine;
use App\Runtime\AgentRuntime;
use App\Runtime\ReplayRuntime;
use App\Runtime\TraceRuntime;
use App\Runtime\EvolutionRuntime;
use App\Runtime\StreamRuntime;
use App\Memory\MemoryEngine;
use App\Memory\MemoryStore;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    protected function runtimeService(): DecisionRuntime
    {
        $events = new EventBus();
        return new DecisionRuntime($events);
    }

    public function predict(Request $request)
    {
        $request->validate(['context' => 'required|array']);

        $task = AiTask::create([
            'user_id' => $request->user()?->id,
            'type' => 'inventory_prediction',
            'payload' => ['context' => $request->input('context')],
            'status' => 'queued',
        ]);

        $result = $this->runtimeService()->forecast($request->input('context'));

        return response()->json([
            'ok' => true,
            'task_id' => $task->id,
            'prediction' => $result,
        ]);
    }
}

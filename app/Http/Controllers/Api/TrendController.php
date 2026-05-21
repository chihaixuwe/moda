<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiTask;
use App\Runtime\AgentRuntime;
use App\Runtime\DecisionRuntime;
use App\Runtime\EventBus;
use App\Runtime\WorkflowEngine;
use App\Runtime\ReplayRuntime;
use App\Runtime\TraceRuntime;
use App\Runtime\EvolutionRuntime;
use App\Runtime\StreamRuntime;
use App\Memory\MemoryEngine;
use App\Memory\MemoryStore;
use Illuminate\Http\Request;

class TrendController extends Controller
{
    protected function runtimeService(): array
    {
        $events = new EventBus();
        $engine = new AgentRuntime($events);
        return [$events, $engine];
    }

    public function analyze(Request $request)
    {
        $request->validate(['prompt' => 'required|string']);

        $prompt = $request->input('prompt');
        $task = AiTask::create([
            'user_id' => $request->user()?->id,
            'type' => 'trend_analysis',
            'payload' => ['prompt' => $prompt],
            'status' => 'queued',
        ]);

        [$events, $agent] = $this->runtimeService();
        $analysis = $agent->run('trend-agent', $prompt);
        $events->dispatch('TrendDiscovered', ['trend' => $analysis]);

        return response()->json([
            'ok' => true,
            'task_id' => $task->id,
            'trend' => $analysis,
        ]);
    }
}

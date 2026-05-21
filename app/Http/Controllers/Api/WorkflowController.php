<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\AiTask;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function run(Request $request)
    {
        $workflow = $request->input('workflow');

        if (!$workflow) {
            return response()->json([
                'ok' => false,
                'error' => 'workflow is required'
            ], 400);
        }

        $task = AiTask::create([
            'user_id' => $request->user()?->id,
            'type' => 'workflow_run',
            'payload' => [
                'workflow' => $workflow
            ],
            'status' => 'queued',
        ]);

        return response()->json([
            'ok' => true,
            'run_id' => $task->id
        ]);
    }
}
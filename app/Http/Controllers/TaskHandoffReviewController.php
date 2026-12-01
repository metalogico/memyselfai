<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\TaskHandoff;
use App\TaskWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskHandoffReviewController extends Controller
{
    public function __invoke(Request $request, Task $task, TaskHandoff $handoff, TaskWorkflow $workflow): TaskResource
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'request_changes'])],
            'feedback' => ['required_if:decision,request_changes', 'nullable', 'string', 'max:20000'],
        ]);

        return new TaskResource($workflow->reviewHandoff($task->id, $handoff->id, $data['decision'], $data['feedback'] ?? null));
    }
}

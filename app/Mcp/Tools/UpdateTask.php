<?php

namespace App\Mcp\Tools;

use App\Http\Resources\TaskResource;
use App\TaskWorkflow;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_task')]
#[Description('Partially update an existing task: name, description, priority, status, assignee, due_date or depends_on_task_id. Set description, due_date or depends_on_task_id to null to clear them. A dependency must be in the same project and cannot create a cycle. Cannot change project or milestone, or delete a task. While a handoff is pending, only the human can change status or assignee by reviewing it in the app.')]
#[IsIdempotent]
class UpdateTask extends TaskTool
{
    public function schema(JsonSchema $schema): array
    {
        return ['task_id' => $schema->integer()->min(1)->required(), ...$this->taskSchema($schema, creating: false)];
    }

    public function handle(Request $request, TaskWorkflow $workflow): ResponseFactory
    {
        $data = $this->validateArguments($request, [
            'task_id' => ['required', 'integer', 'min:1', 'exists:tasks,id'],
            ...$this->taskRules(creating: false),
        ]);
        $taskId = $data['task_id'];
        unset($data['task_id']);
        $this->requireChanges($data);
        $task = $workflow->updateTask($taskId, $data);

        return Response::structured(['data' => (new TaskResource($task->load(['project', 'milestone', 'dependsOn'])))->resolve()]);
    }
}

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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('submit_task_handoff')]
#[Description('Deliver the result of an open task assigned to Agent for human review. Records the summary and optional link and moves the task to Me / In review. A task may have one pending handoff.')]
#[IsDestructive(false)]
class SubmitTaskHandoff extends MeMyselfAiTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()->min(1)->required(),
            'summary' => $schema->string()->min(1)->max(20000)->required()->description('What was delivered and how it can be verified.'),
            'url' => $schema->string()->nullable()->max(2048)->description('Optional HTTP or HTTPS link to the result.'),
        ];
    }

    public function handle(Request $request, TaskWorkflow $workflow): ResponseFactory
    {
        $data = $this->validateArguments($request, [
            'task_id' => ['required', 'integer', 'min:1', 'exists:tasks,id'],
            'summary' => ['required', 'string', 'max:20000'],
            'url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ]);
        $url = filled($data['url'] ?? null) ? $data['url'] : null;
        $task = $workflow->submitHandoff($data['task_id'], trim($data['summary']), $url);

        return Response::structured(['data' => (new TaskResource($task))->resolve()]);
    }
}

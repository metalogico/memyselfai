<?php

namespace App;

use App\Models\Task;
use App\Models\TaskHandoff;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskWorkflow
{
    public function submitHandoff(int $taskId, string $summary, ?string $url): Task
    {
        return $this->transact($taskId, function (Task $task) use ($summary, $url): Task {
            if ($task->pendingHandoff()->exists()) {
                throw ValidationException::withMessages([
                    'task_id' => 'This task already has a handoff awaiting review.',
                ]);
            }

            if ($task->assignee !== 'agent' || $task->status === 'done') {
                throw ValidationException::withMessages([
                    'task_id' => 'Choose an open task assigned to Agent.',
                ]);
            }

            $task->handoffs()->create([
                'summary' => $summary,
                'url' => $url,
                'outcome' => TaskHandoff::Pending,
            ]);
            $task->update(['status' => 'in_review', 'assignee' => 'me']);

            return $task->loadDetails();
        });
    }

    public function reviewHandoff(int $taskId, int $handoffId, string $decision, ?string $feedback): Task
    {
        return $this->transact($taskId, function (Task $task) use ($handoffId, $decision, $feedback): Task {
            $handoff = $task->pendingHandoff()->find($handoffId);
            abort_if($handoff === null, 409, 'This handoff is no longer awaiting review. Open the latest handoff and try again.');

            $approved = $decision === 'approve';
            $handoff->update([
                'outcome' => $approved ? TaskHandoff::Approved : TaskHandoff::ChangesRequested,
                'feedback' => $approved ? null : $feedback,
                'reviewed_at' => now(),
            ]);
            $task->update($approved
                ? ['status' => 'done', 'assignee' => 'me']
                : ['status' => 'in_progress', 'assignee' => 'agent']);

            return $task->loadDetails();
        });
    }

    /**
     * @param  array{name?: string, description?: string|null, priority?: string, status?: string, assignee?: string, due_date?: string|null, project_id?: int, milestone_id?: int|null, depends_on_task_id?: int|null}  $attributes
     */
    public function updateTask(int $taskId, array $attributes): Task
    {
        return $this->transact($taskId, function (Task $task) use ($attributes): Task {
            $task->fill($attributes);

            if ($task->isDirty(['status', 'assignee']) && $task->pendingHandoff()->exists()) {
                throw ValidationException::withMessages([
                    'handoff' => 'Review the pending handoff to change this task’s status or assignee.',
                ]);
            }

            $task->save();

            return $task;
        });
    }

    /**
     * @param  Closure(Task): Task  $operation
     */
    private function transact(int $taskId, Closure $operation): Task
    {
        return DB::transaction(function () use ($taskId, $operation): Task {
            $task = Task::query()->lockForUpdate()->findOrFail($taskId);

            return $operation($task);
        }, attempts: 5);
    }
}

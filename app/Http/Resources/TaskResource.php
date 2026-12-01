<?php

namespace App\Http\Resources;

use App\Models\TaskHandoff;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'priority' => $this->priority,
            'status' => $this->status,
            'assignee' => $this->assignee,
            'due_date' => $this->due_date?->toDateString(),
            'project_id' => $this->project_id,
            'milestone_id' => $this->milestone_id,
            'depends_on_task_id' => $this->depends_on_task_id,
            'depends_on' => $this->whenLoaded('dependsOn', fn () => $this->dependsOn?->only(['id', 'name'])),
            'project' => $this->whenLoaded('project', fn () => $this->project->only(['id', 'name', 'color'])),
            'milestone' => $this->whenLoaded('milestone', fn () => $this->milestone ? [
                'id' => $this->milestone->id,
                'name' => $this->milestone->name,
                'due_date' => $this->milestone->due_date?->toDateString(),
            ] : null),
            'pending_handoff_id' => $this->whenLoaded('handoffs',
                fn () => $this->handoffs->firstWhere('outcome', TaskHandoff::Pending)?->id,
                $this->whenHas('pending_handoff_id'),
            ),
            'handoffs' => $this->whenLoaded('handoffs',
                fn () => TaskHandoffResource::collection($this->handoffs)->resolve($request),
            ),
        ];
    }
}

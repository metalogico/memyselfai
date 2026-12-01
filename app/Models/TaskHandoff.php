<?php

namespace App\Models;

use Database\Factories\TaskHandoffFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskHandoff extends Model
{
    /** @use HasFactory<TaskHandoffFactory> */
    use HasFactory;

    public const Pending = 'pending';

    public const Approved = 'approved';

    public const ChangesRequested = 'changes_requested';

    protected $fillable = ['summary', 'url', 'outcome', 'feedback', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}

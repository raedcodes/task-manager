<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * Priority is intentionally not mass assignable: it is managed by
     * the model events below and by drag & drop reordering only.
     */
    protected $fillable = ['name', 'project_id'];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'project_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // New tasks are added to the bottom of their project's list.
        static::creating(function (Task $task): void {
            $task->priority ??= static::nextPriority($task->project_id);
        });

        // A task moved to another project goes to the bottom of that project's list.
        static::updating(function (Task $task): void {
            if ($task->isDirty('project_id')) {
                $task->priority = static::nextPriority($task->project_id);
            }
        });

        // Close the gap left by a moved or deleted task so priorities stay 1, 2, 3, ...
        static::updated(function (Task $task): void {
            if ($task->wasChanged('project_id')) {
                static::closeGap($task->getOriginal('project_id'), $task->getOriginal('priority'));
            }
        });

        static::deleted(function (Task $task): void {
            static::closeGap($task->project_id, $task->priority);
        });
    }

    //set priority of new task to 1 or one more than the current max for that project
    private static function nextPriority(int $projectId): int
    {
        return (static::where('project_id', $projectId)->max('priority') ?? 0) + 1;
    }

    // Sync the priorities of remaining tasks after a task is moved or deleted.
    private static function closeGap(int $projectId, int $priority): void
    {
        static::where('project_id', $projectId)
            ->where('priority', '>', $priority)
            ->decrement('priority');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('priority');
    }

    public function scopeInProject(Builder $query, ?int $projectId): void
    {
        $query->when($projectId, fn(Builder $query) => $query->where('project_id', $projectId));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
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
        // New tasks are added to the bottom of the list.
        static::creating(function (Task $task): void {
            $task->priority ??= (static::max('priority') ?? 0) + 1;
        });

        // Close the gap left by a deleted task so priorities stay 1, 2, 3, ...
        static::deleted(function (Task $task): void {
            static::where('priority', '>', $task->priority)->decrement('priority');
        });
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
        $query->when($projectId, fn (Builder $query) => $query->where('project_id', $projectId));
    }
}

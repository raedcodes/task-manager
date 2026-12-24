<?php

namespace App\Services;

use App\Actions\ReorderTasks;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function __construct(
        private ReorderTasks $reorderTasks
    ) {}

    /**
     * @return Collection<int, Task>
     */
    public function getTasks(?int $projectId = null): Collection
    {
        return Task::inProject($projectId)->ordered()->get();
    }

    public function createTask(array $data): Task
    {
        return Task::create($data);
    }

    public function updateTask(Task $task, array $data): Task
    {
        // Moving a task to another project also renumbers the old one.
        DB::transaction(fn () => $task->update($data));

        return $task;
    }

    public function deleteTask(Task $task): void
    {
        DB::transaction(fn () => $task->delete());
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorderTasks(Project $project, array $orderedIds): void
    {
        $this->reorderTasks->handle($project, $orderedIds);
    }
}

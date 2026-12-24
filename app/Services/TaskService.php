<?php

namespace App\Services;

use App\Actions\ReorderTasks;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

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
        return Task::with('project')->inProject($projectId)->ordered()->get();
    }

    public function createTask(array $data): Task
    {
        return Task::create($data);
    }

    public function updateTask(Task $task, array $data): Task
    {
        $task->update($data);

        return $task;
    }

    public function deleteTask(Task $task): void
    {
        $task->delete();
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorderTasks(array $orderedIds): void
    {
        $this->reorderTasks->handle($orderedIds);
    }
}

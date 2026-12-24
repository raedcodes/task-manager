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
        return DB::transaction(function () use ($data): Task {
            $this->lockProjects($data['project_id']);

            return Task::create($data);
        });
    }

    public function updateTask(Task $task, array $data): Task
    {
        return DB::transaction(function () use ($task, $data): Task {
            // Moving a task to another project also renumbers the old one.
            $this->lockProjects($task->project_id, $data['project_id']);

            $task->refresh()->update($data);

            return $task;
        });
    }

    public function deleteTask(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $this->lockProjects($task->project_id);

            $task->refresh()->delete();
        });
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorderTasks(Project $project, array $orderedIds): void
    {
        DB::transaction(function () use ($project, $orderedIds): void {
            $this->lockProjects($project->id);

            $this->reorderTasks->handle($project, $orderedIds);
        });
    }

    /**
     * Make simultaneous changes to a project's priorities wait for each other.
     *
     * Call inside a transaction, before reading any priority. Locking in id
     * order keeps two opposite moves from deadlocking.
     */
    private function lockProjects(int ...$projectIds): void
    {
        Project::whereKey($projectIds)->orderBy('id')->lockForUpdate()->get();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService,
        private ProjectService $projectService
    ) {}

    public function index(?Project $project = null): View
    {
        return view('tasks.index', [
            'tasks' => $this->taskService->getTasks($project?->id),
            'projects' => $this->projectService->getProjects(),
            'selectedProjectId' => $project?->id,
        ]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $task = $this->taskService->createTask($request->validated());

        return to_route('projects.tasks.index', $task->project_id)
            ->with('status', 'Task created.');
    }

    public function edit(Task $task): View
    {
        return view('tasks.edit', [
            'task' => $task,
            'projects' => $this->projectService->getProjects(),
        ]);
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task = $this->taskService->updateTask($task, $request->validated());

        return to_route('projects.tasks.index', $task->project_id)
            ->with('status', 'Task updated.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->taskService->deleteTask($task);

        return back()->with('status', 'Task deleted.');
    }

    public function reorder(ReorderTasksRequest $request, Project $project): Response
    {
        $this->taskService->reorderTasks($project, $request->orderedIds());

        return response()->noContent();
    }
}

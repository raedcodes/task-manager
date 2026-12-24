<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\TaskRequest;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService,
        private ProjectService $projectService
    ) {}

    public function index(Request $request): View
    {
        $selectedProjectId = $request->integer('project_id') ?: null;

        return view('tasks.index', [
            'tasks' => $this->taskService->getTasks($selectedProjectId),
            'projects' => $this->projectService->getProjects(),
            'selectedProjectId' => $selectedProjectId,
        ]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $task = $this->taskService->createTask($request->validated());

        return to_route('tasks.index', ['project_id' => $task->project_id])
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

        return to_route('tasks.index', ['project_id' => $task->project_id])
            ->with('status', 'Task updated.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->taskService->deleteTask($task);

        return back()->with('status', 'Task deleted.');
    }

    public function reorder(ReorderTasksRequest $request): Response
    {
        $this->taskService->reorderTasks($request->orderedIds());

        return response()->noContent();
    }
}

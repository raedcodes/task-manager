<?php

namespace App\Http\Controllers;

use App\Actions\ReorderTasks;
use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $selectedProjectId = $request->integer('project_id') ?: null;

        return view('tasks.index', [
            'tasks' => Task::with('project')->inProject($selectedProjectId)->ordered()->get(),
            'projects' => Project::orderBy('name')->get(),
            'selectedProjectId' => $selectedProjectId,
        ]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $task = Task::create($request->validated());

        return to_route('tasks.index', ['project_id' => $task->project_id])
            ->with('status', 'Task created.');
    }

    public function edit(Task $task): View
    {
        return view('tasks.edit', [
            'task' => $task,
            'projects' => Project::orderBy('name')->get(),
        ]);
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return to_route('tasks.index', ['project_id' => $task->project_id])
            ->with('status', 'Task updated.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $task->delete();

        return back()->with('status', 'Task deleted.');
    }

    public function reorder(ReorderTasksRequest $request, ReorderTasks $reorderTasks): Response
    {
        $reorderTasks->handle($request->orderedIds());

        return response()->noContent();
    }
}

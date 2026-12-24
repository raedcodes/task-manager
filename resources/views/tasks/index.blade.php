<x-layout title="Tasks">
    <h1 class="mb-8 text-3xl font-bold">Tasks</h1>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-center gap-2">
            <label for="project-filter" class="font-medium">Project</label>
            <select id="project-filter" onchange="window.location.href = this.value"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2">
                <option value="{{ route('tasks.index') }}">All projects</option>
                @foreach ($projects as $project)
                    <option value="{{ route('projects.tasks.index', $project) }}" @selected($selectedProjectId === $project->id)>
                        {{ $project->name }}
                    </option>
                @endforeach
            </select>

            @if ($selectedProjectId)
                <form method="POST" action="{{ route('projects.destroy', $selectedProjectId) }}"
                      onsubmit="return confirm('Delete this project and all of its tasks ({{ $tasks->count() }})? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm text-red-600 hover:underline">Delete project</button>
                </form>
            @endif
        </div>

        <form method="POST" action="{{ route('projects.store') }}">
            @csrf
            <div class="flex gap-2">
                <label for="project-name" class="sr-only">New project name</label>
                <input id="project-name" type="text" name="name" placeholder="New project" required maxlength="100"
                       class="rounded-md border border-gray-300 px-3 py-2">
                <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-white hover:bg-gray-700">
                    Add project
                </button>
            </div>
            @error('name', 'project')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </form>
    </div>

    <form method="POST" action="{{ route('tasks.store') }}" class="mb-8 rounded-lg bg-white p-4 shadow-sm">
        @csrf
        @include('tasks.partials.form', ['task' => null, 'defaultProjectId' => $selectedProjectId])
        <button type="submit" class="mt-3 rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-500">
            Add task
        </button>
    </form>

    @if ($projects->isEmpty())
        <p class="text-center text-gray-500">No projects yet. Create one above, then add your first task.</p>
    @elseif ($tasks->isEmpty())
        <p class="text-center text-gray-500">No tasks yet. Add your first one above.</p>
    @elseif ($selectedProjectId)
        <p class="mb-2 text-sm text-gray-500">Drag tasks by the handle to change their priority.</p>

        @include('tasks.partials.list', ['reorderUrl' => route('projects.tasks.reorder', $selectedProjectId)])
    @else
        <p class="mb-2 text-sm text-gray-500">Open a project to change the priority of its tasks.</p>

        @php($tasksByProject = $tasks->groupBy('project_id'))

        @foreach ($projects as $project)
            @continue(! $tasksByProject->has($project->id))

            <section class="mb-6">
                <h2 class="mb-2 text-lg font-semibold">
                    <a href="{{ route('projects.tasks.index', $project) }}" class="hover:underline">{{ $project->name }}</a>
                </h2>

                @include('tasks.partials.list', ['tasks' => $tasksByProject[$project->id], 'reorderUrl' => null])
            </section>
        @endforeach
    @endif
</x-layout>

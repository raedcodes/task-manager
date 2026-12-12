<x-layout title="Tasks">
    <h1 class="mb-8 text-3xl font-bold">Tasks</h1>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <form method="GET" action="{{ route('tasks.index') }}" class="flex items-center gap-2">
            <label for="project-filter" class="font-medium">Project</label>
            <select id="project-filter" name="project_id" onchange="this.form.submit()"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2">
                <option value="">All projects</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected($selectedProjectId === $project->id)>
                        {{ $project->name }}
                    </option>
                @endforeach
            </select>
            <noscript><button type="submit" class="rounded-md border px-3 py-2">Filter</button></noscript>
        </form>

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

    @if ($tasks->isEmpty())
        <p class="text-center text-gray-500">No tasks yet. Add your first one above.</p>
    @else
        <p class="mb-2 text-sm text-gray-500">Drag tasks by the handle to change their priority.</p>

        <ul id="task-list" data-reorder-url="{{ route('tasks.reorder') }}" class="space-y-2">
            @foreach ($tasks as $task)
                <li data-id="{{ $task->id }}" class="flex items-center gap-3 rounded-lg bg-white px-4 py-3 shadow-sm">
                    <span data-handle class="cursor-grab select-none text-gray-400" title="Drag to reorder">&#9776;</span>

                    <span data-priority="{{ $task->priority }}" class="w-10 font-mono text-sm text-gray-500">
                        #{{ $task->priority }}
                    </span>

                    <span class="flex-1">{{ $task->name }}</span>

                    @if ($task->project)
                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs text-blue-800">
                            {{ $task->project->name }}
                        </span>
                    @endif

                    <a href="{{ route('tasks.edit', $task) }}" class="text-sm text-blue-600 hover:underline">Edit</a>

                    <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                          onsubmit="return confirm('Delete this task?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>

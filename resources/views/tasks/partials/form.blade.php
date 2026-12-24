@php
    $currentProjectId = (int) old('project_id', $task?->project_id ?? $defaultProjectId ?? null);
@endphp

<div class="flex flex-col gap-3 sm:flex-row">
    <div class="flex-1">
        <label for="task-name" class="sr-only">Task name</label>
        <input id="task-name" type="text" name="name" value="{{ old('name', $task?->name) }}"
               placeholder="What needs to be done?" required maxlength="255"
               class="w-full rounded-md border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="task-project" class="sr-only">Project</label>
        <select id="task-project" name="project_id" required
                class="w-full rounded-md border border-gray-300 px-3 py-2 sm:w-48">
            <option value="" disabled @selected(!$currentProjectId)>Select a project</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected($currentProjectId === $project->id)>
                    {{ $project->name }}
                </option>
            @endforeach
        </select>
        @error('project_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

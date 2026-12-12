<x-layout title="Edit task">
    <h1 class="mb-8 text-3xl font-bold">Edit task</h1>

    <form method="POST" action="{{ route('tasks.update', $task) }}" class="rounded-lg bg-white p-4 shadow-sm">
        @csrf
        @method('PUT')
        @include('tasks.partials.form', ['task' => $task])

        <div class="mt-3 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-500">
                Save changes
            </button>
            <a href="{{ route('tasks.index', ['project_id' => $task->project_id]) }}" class="text-gray-600 hover:underline">
                Cancel
            </a>
        </div>
    </form>
</x-layout>

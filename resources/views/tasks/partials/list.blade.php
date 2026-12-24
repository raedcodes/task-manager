<ul @if ($reorderUrl) id="task-list" data-reorder-url="{{ $reorderUrl }}" @endif class="space-y-2">
    @foreach ($tasks as $task)
        <li data-id="{{ $task->id }}" class="flex items-center gap-3 rounded-lg bg-white px-4 py-3 shadow-sm">
            @if ($reorderUrl)
                <span data-handle class="cursor-grab select-none text-gray-400" title="Drag to reorder">&#9776;</span>
            @endif

            <span data-priority="{{ $task->priority }}" class="w-10 font-mono text-sm text-gray-500">
                #{{ $task->priority }}
            </span>

            <span class="flex-1">{{ $task->name }}</span>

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

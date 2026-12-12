<?php

namespace App\Actions;

use App\Models\Task;
use Illuminate\Support\Facades\DB;

class ReorderTasks
{
    /**
     * Give the tasks their existing priority slots back in the new order.
     *
     * Reusing the slots (instead of numbering from 1) means a filtered list,
     * e.g. one project's tasks, can be reordered without moving any other task.
     *
     * @param  list<int>  $orderedIds
     */
    public function handle(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds): void {
            $slots = Task::whereIn('id', $orderedIds)
                ->orderBy('priority')
                ->lockForUpdate()
                ->pluck('priority');

            foreach ($orderedIds as $index => $taskId) {
                Task::whereKey($taskId)->update(['priority' => $slots[$index]]);
            }
        });
    }
}

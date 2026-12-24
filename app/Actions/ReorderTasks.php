<?php

namespace App\Actions;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

class ReorderTasks
{
    /**
     * Give the project's tasks their existing priority slots back in the new order.
     *
     * Reusing the slots (instead of numbering from 1) keeps priorities unique
     * even if a task was added in another tab and is missing from the list.
     *
     * @param  list<int>  $orderedIds
     */
    public function handle(Project $project, array $orderedIds): void
    {
        DB::transaction(function () use ($project, $orderedIds): void {
            $slots = $project->tasks()
                ->whereIn('id', $orderedIds)
                ->orderBy('priority')
                ->lockForUpdate()
                ->pluck('priority');

            foreach ($orderedIds as $index => $taskId) {
                $project->tasks()->whereKey($taskId)->update(['priority' => $slots[$index]]);
            }
        });
    }
}

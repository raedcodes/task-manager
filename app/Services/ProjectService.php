<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;

class ProjectService
{
    /**
     * @return Collection<int, Project>
     */
    public function getProjects(): Collection
    {
        return Project::orderBy('name')->get();
    }

    public function createProject(array $data): Project
    {
        return Project::create($data);
    }

    /**
     * The project's tasks are deleted with it by the foreign key's cascade.
     */
    public function deleteProject(Project $project): void
    {
        $project->delete();
    }
}

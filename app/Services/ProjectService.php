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
}

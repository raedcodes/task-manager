<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $projects = Project::factory()->createMany([
            ['name' => 'Website Redesign'],
            ['name' => 'Mobile App'],
            ['name' => 'Marketing'],
        ]);

        $projects->each(fn (Project $project) => Task::factory()->count(4)->for($project)->create());
    }
}

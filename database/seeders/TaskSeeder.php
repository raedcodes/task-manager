<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tasksByProject = [
            'Website Redesign' => [
                'Audit the current site navigation',
                'Update the homepage layout',
                'Rewrite the product page copy',
                'Test the mobile navigation menu',
            ],
            'Mobile App' => [
                'Create the account setup flow',
                'Design the home screen wireframes',
                'Test push notification settings',
                'Review the app store screenshots',
            ],
            'Marketing' => [
                'Draft the product launch campaign',
                'Write the monthly newsletter',
                'Schedule social media announcements',
                'Review campaign engagement metrics',
            ],
        ];

        foreach ($tasksByProject as $projectName => $taskNames) {
            // Usually created by ProjectSeeder; created here if this seeder runs on its own.
            $project = Project::firstOrCreate(['name' => $projectName]);

            foreach ($taskNames as $taskName) {
                Task::factory()->for($project)->create(['name' => $taskName]);
            }
        }

        Task::factory()->count(2)->for(Project::firstWhere('name', 'Website Redesign'))->create();
    }
}

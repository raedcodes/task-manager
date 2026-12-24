<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Priority is left out on purpose: the Task model assigns it on create.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->randomElement([
                'Review the project timeline',
                'Update the homepage layout',
                'Write the onboarding email',
                'Test the sign-up flow',
                'Prepare the launch checklist',
                'Collect feedback from users',
                'Fix the navigation menu',
                'Create the mobile wireframes',
                'Draft the campaign brief',
                'Update the product screenshots',
                'Review open support requests',
                'Plan the next sprint',
                'Check the analytics dashboard',
                'Publish the revised copy',
                'Schedule the client review',
                'Organize the shared files',
                'Verify the payment flow',
                'Summarize the meeting notes',
                'Prepare the weekly status report',
                'Follow up with the design team',
            ]),
        ];
    }
}

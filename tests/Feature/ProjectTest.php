<?php

use App\Models\Project;
use App\Models\Task;

it('creates a project and switches the list to it', function () {
    $this->post(route('projects.store'), ['name' => 'Website'])
        ->assertRedirect(route('projects.tasks.index', Project::first()));

    expect(Project::where('name', 'Website')->exists())->toBeTrue();
});

it('rejects a duplicate project name', function () {
    Project::factory()->create(['name' => 'Website']);

    $this->post(route('projects.store'), ['name' => 'Website'])
        ->assertSessionHasErrorsIn('project', 'name');

    expect(Project::count())->toBe(1);
});

it('deletes a project and its tasks only', function () {
    $project = Project::factory()->create();
    $tasks = Task::factory()->count(2)->for($project)->create();
    $other = Task::factory()->create();

    $this->delete(route('projects.destroy', $project))
        ->assertRedirect(route('tasks.index'));

    $this->assertModelMissing($project);
    $tasks->each(fn (Task $task) => $this->assertModelMissing($task));
    $this->assertModelExists($other);
    $this->assertModelExists($other->project);
});

it('returns 404 when deleting a project that does not exist', function () {
    $this->delete(route('projects.destroy', 999))->assertNotFound();
});

it('shows the delete button only on a project page', function () {
    $project = Project::factory()->create();

    $this->get(route('projects.tasks.index', $project))->assertSee('Delete project');
    $this->get(route('tasks.index'))->assertDontSee('Delete project');
});

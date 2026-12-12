<?php

use App\Models\Project;

it('creates a project and switches the list to it', function () {
    $this->post(route('projects.store'), ['name' => 'Website'])
        ->assertRedirect(route('tasks.index', ['project_id' => Project::first()->id]));

    expect(Project::where('name', 'Website')->exists())->toBeTrue();
});

it('rejects a duplicate project name', function () {
    Project::factory()->create(['name' => 'Website']);

    $this->post(route('projects.store'), ['name' => 'Website'])
        ->assertSessionHasErrorsIn('project', 'name');

    expect(Project::count())->toBe(1);
});

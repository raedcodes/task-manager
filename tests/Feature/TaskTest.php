<?php

use App\Models\Project;
use App\Models\Task;

it('redirects the home page to the task list', function () {
    $this->get('/')->assertRedirect(route('tasks.index'));
});

it('lists tasks ordered by priority', function () {
    $project = Project::factory()->create();
    $first = Task::factory()->for($project)->create(['name' => 'First task']);
    $second = Task::factory()->for($project)->create(['name' => 'Second task']);

    $this->get(route('projects.tasks.index', $project))
        ->assertOk()
        ->assertSee(route('projects.tasks.reorder', $project))
        ->assertSeeInOrder([$first->name, $second->name]);
});

it('groups all tasks by project without drag and drop', function () {
    $beta = Project::factory()->create(['name' => 'Beta']);
    $alpha = Project::factory()->create(['name' => 'Alpha']);
    Task::factory()->for($beta)->create(['name' => 'Beta task']);
    Task::factory()->for($alpha)->create(['name' => 'Alpha task']);

    $this->get(route('tasks.index'))
        ->assertOk()
        ->assertSeeInOrder(['Alpha task', 'Beta task'])
        ->assertDontSee('data-handle', false)
        ->assertDontSee('data-reorder-url', false);
});

it('adds a new task to the bottom of its project', function () {
    $project = Project::factory()->create();
    Task::factory()->count(2)->for($project)->create();

    $this->post(route('tasks.store'), ['name' => 'New task', 'project_id' => $project->id])
        ->assertRedirect(route('projects.tasks.index', $project))
        ->assertSessionHasNoErrors();

    expect(Task::firstWhere('name', 'New task'))
        ->priority->toBe(3)
        ->project_id->toBe($project->id);
});

it('starts priorities at 1 in each project', function () {
    Task::factory()->count(2)->for(Project::factory())->create();

    expect(Task::factory()->create()->priority)->toBe(1);
});

it('requires a task name', function () {
    $project = Project::factory()->create();

    $this->post(route('tasks.store'), ['name' => '', 'project_id' => $project->id])
        ->assertSessionHasErrors('name');

    expect(Task::count())->toBe(0);
});

it('requires a project', function () {
    $this->post(route('tasks.store'), ['name' => 'Task'])
        ->assertSessionHasErrors('project_id');

    expect(Task::count())->toBe(0);
});

it('rejects a project that does not exist', function () {
    $this->post(route('tasks.store'), ['name' => 'Task', 'project_id' => 999])
        ->assertSessionHasErrors('project_id');
});

it('shows the edit form', function () {
    $task = Task::factory()->create();

    $this->get(route('tasks.edit', $task))
        ->assertOk()
        ->assertSee($task->name);
});

it('updates a task', function () {
    $task = Task::factory()->create();
    $project = Project::factory()->create();

    $this->put(route('tasks.update', $task), ['name' => 'Renamed', 'project_id' => $project->id])
        ->assertRedirect(route('projects.tasks.index', $project));

    expect($task->fresh())
        ->name->toBe('Renamed')
        ->project_id->toBe($project->id);
});

it('ignores a priority sent through the update form', function () {
    $task = Task::factory()->create();

    $this->put(route('tasks.update', $task), [
        'name' => 'Renamed',
        'project_id' => $task->project_id,
        'priority' => 50,
    ])->assertSessionHasNoErrors();

    expect($task->fresh())
        ->name->toBe('Renamed')
        ->priority->toBe(1);
});

it('moves a task to the bottom of another project and closes the old gap', function () {
    [$from, $to] = Project::factory()->count(2)->create();
    [$first, $moved, $last] = Task::factory()->count(3)->for($from)->create();
    $existing = Task::factory()->count(3)->for($to)->create();

    $this->put(route('tasks.update', $moved), ['name' => 'Moved', 'project_id' => $to->id])
        ->assertRedirect(route('projects.tasks.index', $to));

    expect($moved->fresh()->priority)->toBe(4)
        ->and($first->fresh()->priority)->toBe(1)
        ->and($last->fresh()->priority)->toBe(2)
        ->and($existing->map(fn (Task $task) => $task->fresh()->priority)->all())->toBe([1, 2, 3]);
});

it('deletes a task and closes the priority gap in its project only', function () {
    $project = Project::factory()->create();
    [$first, $second, $third] = Task::factory()->count(3)->for($project)->create();
    $others = Task::factory()->count(3)->for(Project::factory())->create();

    $this->delete(route('tasks.destroy', $second))->assertRedirect();

    $this->assertModelMissing($second);
    expect($first->fresh()->priority)->toBe(1)
        ->and($third->fresh()->priority)->toBe(2)
        ->and($others->map(fn (Task $task) => $task->fresh()->priority)->all())->toBe([1, 2, 3]);
});

it('reorders the tasks of one project', function () {
    $project = Project::factory()->create();
    [$a, $b, $c] = Task::factory()->count(3)->for($project)->create();
    $other = Task::factory()->create();

    $this->patchJson(route('projects.tasks.reorder', $project), ['ids' => [$c->id, $a->id, $b->id]])
        ->assertNoContent();

    expect($c->fresh()->priority)->toBe(1)
        ->and($a->fresh()->priority)->toBe(2)
        ->and($b->fresh()->priority)->toBe(3)
        ->and($other->fresh()->priority)->toBe(1);
});

it('rejects reordering tasks from another project', function () {
    $project = Project::factory()->create();
    $task = Task::factory()->for($project)->create();
    $other = Task::factory()->create();

    $this->patchJson(route('projects.tasks.reorder', $project), ['ids' => [$other->id, $task->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids.0');
});

it('rejects an invalid reorder request', function (array $payload) {
    $task = Task::factory()->create();

    $this->patchJson(route('projects.tasks.reorder', $task->project_id), $payload)->assertUnprocessable();
})->with([
    'missing ids' => [[]],
    'unknown task' => [['ids' => [999]]],
    'duplicate ids' => [['ids' => [1, 1]]],
]);

it('filters tasks by project', function () {
    $project = Project::factory()->create();
    Task::factory()->for($project)->create(['name' => 'Inside project']);
    Task::factory()->create(['name' => 'Outside project']);

    $this->get(route('projects.tasks.index', $project))
        ->assertOk()
        ->assertSee('Inside project')
        ->assertDontSee('Outside project');
});

it('returns 404 when filtering by a project that does not exist', function () {
    $this->get(route('projects.tasks.index', 999))->assertNotFound();
});

it('asks for a project first when there are none', function () {
    $this->get(route('tasks.index'))
        ->assertOk()
        ->assertSee('No projects yet.')
        ->assertDontSee('No tasks yet.');

    Project::factory()->create();

    $this->get(route('tasks.index'))
        ->assertSee('No tasks yet.')
        ->assertDontSee('No projects yet.');
});

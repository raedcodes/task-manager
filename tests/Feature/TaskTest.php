<?php

use App\Models\Project;
use App\Models\Task;

it('redirects the home page to the task list', function () {
    $this->get('/')->assertRedirect(route('tasks.index'));
});

it('lists tasks ordered by priority', function () {
    $first = Task::factory()->create(['name' => 'First task']);
    $second = Task::factory()->create(['name' => 'Second task']);

    $this->get(route('tasks.index'))
        ->assertOk()
        ->assertSeeInOrder([$first->name, $second->name]);
});

it('adds a new task to the bottom of the list', function () {
    Task::factory()->count(2)->create();
    $project = Project::factory()->create();

    $this->post(route('tasks.store'), ['name' => 'New task', 'project_id' => $project->id])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Task::firstWhere('name', 'New task'))
        ->priority->toBe(3)
        ->project_id->toBe($project->id);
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
        ->assertRedirect(route('tasks.index', ['project_id' => $project->id]));

    expect($task->fresh())
        ->name->toBe('Renamed')
        ->project_id->toBe($project->id);
});

it('ignores a priority sent through the update form', function () {
    $task = Task::factory()->create();

    $this->put(route('tasks.update', $task), ['name' => 'Renamed', 'priority' => 50]);

    expect($task->fresh()->priority)->toBe(1);
});

it('deletes a task and closes the priority gap', function () {
    $first = Task::factory()->create();
    $second = Task::factory()->create();
    $third = Task::factory()->create();

    $this->delete(route('tasks.destroy', $second))->assertRedirect();

    $this->assertModelMissing($second);
    expect($first->fresh()->priority)->toBe(1)
        ->and($third->fresh()->priority)->toBe(2);
});

it('reorders tasks', function () {
    $a = Task::factory()->create();
    $b = Task::factory()->create();
    $c = Task::factory()->create();

    $this->patchJson(route('tasks.reorder'), ['ids' => [$c->id, $a->id, $b->id]])
        ->assertNoContent();

    expect($c->fresh()->priority)->toBe(1)
        ->and($a->fresh()->priority)->toBe(2)
        ->and($b->fresh()->priority)->toBe(3);
});

it('reorders a filtered project without moving tasks from other projects', function () {
    $project = Project::factory()->create();

    $a = Task::factory()->for($project)->create();  // priority 1
    $other = Task::factory()->create();              // priority 2
    $b = Task::factory()->for($project)->create();  // priority 3

    $this->patchJson(route('tasks.reorder'), ['ids' => [$b->id, $a->id]])
        ->assertNoContent();

    expect($b->fresh()->priority)->toBe(1)
        ->and($other->fresh()->priority)->toBe(2)
        ->and($a->fresh()->priority)->toBe(3);
});

it('rejects an invalid reorder request', function (array $payload) {
    Task::factory()->create();

    $this->patchJson(route('tasks.reorder'), $payload)->assertUnprocessable();
})->with([
    'missing ids' => [[]],
    'unknown task' => [['ids' => [999]]],
    'duplicate ids' => [['ids' => [1, 1]]],
]);

it('filters tasks by project', function () {
    $project = Project::factory()->create();
    Task::factory()->for($project)->create(['name' => 'Inside project']);
    Task::factory()->create(['name' => 'Outside project']);

    $this->get(route('tasks.index', ['project_id' => $project->id]))
        ->assertOk()
        ->assertSee('Inside project')
        ->assertDontSee('Outside project');
});

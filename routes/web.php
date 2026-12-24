<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

Route::resource('tasks', TaskController::class)->except(['create', 'show']);
Route::get('projects/{project}/tasks', [TaskController::class, 'index'])->name('projects.tasks.index');
Route::patch('projects/{project}/tasks/reorder', [TaskController::class, 'reorder'])->name('projects.tasks.reorder');

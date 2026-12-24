<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['status' => 'ok']);
});

// Registered before the resource routes so "reorder" isn't matched as a {task}.
Route::patch('tasks/reorder', [TaskController::class, 'reorder'])->name('tasks.reorder');
Route::resource('tasks', TaskController::class)->except(['create', 'show']);

Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');

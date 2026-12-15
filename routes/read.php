<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('categories', [CategoryController::class, 'index']);
Route::get('polls/{poll}/links', [LinkController::class, 'index']);
Route::get('polls', [PollController::class, 'index']);
Route::get('archive', [PollController::class, 'index']);
Route::get('polls/{poll}', [PollController::class, 'show'])->whereNumber('poll')->withTrashed();
Route::get('polls/{poll}/responses', [ReportController::class, 'responses'])->withTrashed();
Route::get('polls/{poll}/stats', [ReportController::class, 'stats'])->withTrashed();
Route::get('audit', [ReportController::class, 'audit']);
Route::get('polls/{poll}/responses/export', [ReportController::class, 'export'])->withTrashed();

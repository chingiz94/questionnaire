<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PollController,CategoryController,LinkController,ReportController};
Route::get('categories',[CategoryController::class,'index']);
Route::get('polls/{poll}/links',[LinkController::class,'index']);

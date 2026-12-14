<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PollController,CategoryController,LinkController,ReportController,TokenController};
Route::resource('categories',CategoryController::class)->only('store','update','destroy');
Route::post('polls/{poll}/links',[LinkController::class,'store']);
Route::patch('links/{link}',[LinkController::class,'toggle']);
Route::delete('links/{link}',[LinkController::class,'destroy']);

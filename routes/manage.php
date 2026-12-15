<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PollController,CategoryController,LinkController,ReportController,TokenController};
Route::resource('categories',CategoryController::class)->only('store','update','destroy');
Route::post('polls/{poll}/links',[LinkController::class,'store']);
Route::patch('links/{link}',[LinkController::class,'toggle']);
Route::delete('links/{link}',[LinkController::class,'destroy']);
Route::get('polls/create',[PollController::class,'edit']);
Route::get('polls/{poll}/edit',[PollController::class,'edit']);
Route::post('polls',[PollController::class,'save']);
Route::put('polls/{poll}',[PollController::class,'save']);
Route::delete('polls/{poll}',[PollController::class,'destroy']);
Route::post('polls/{poll}/copy',[PollController::class,'copy']);
Route::patch('polls/{poll}/status',[PollController::class,'status']);
Route::patch('responses/{submission}',[ReportController::class,'exclude']);
Route::resource('tokens',TokenController::class)->only('index','store','destroy');

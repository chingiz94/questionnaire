<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TokenController;
Route::get('polls/{id}/stats',[TokenController::class,'stats'])->whereNumber('id');

<?php

use App\Http\Controllers\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('polls/{id}/stats', [TokenController::class, 'stats'])->whereNumber('id');

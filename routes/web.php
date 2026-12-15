<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\PublicController;
use App\Models\Poll;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::prefix('admin')->group(function () {
    Route::view('login', 'login')->name('login');
    Route::post('login', [LoginController::class, 'store']);
    Route::middleware('auth')->group(function () {
        Route::redirect('/', '/admin/polls');
        Route::post('logout', [LoginController::class, 'destroy']);
        require __DIR__.'/read.php';
        Route::middleware('can:manage,'.Poll::class)->group(function () {
            require __DIR__.'/manage.php';
        });
    });
});
Route::get('/finished', [PublicController::class, 'thanks']);
Route::get('/{code}', [PublicController::class, 'show'])->where('code', '[0-9]{10}');
Route::post('/{code}', [PublicController::class, 'store'])->where('code', '[0-9]{10}')->middleware('throttle:answers');

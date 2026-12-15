<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function store(LoginRequest $request)
    {
        $key = 'login:'.hash('sha256', mb_strtolower($request->login).'|'.$request->ip());
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            if (Auth::attempt($request->validated())) {
                RateLimiter::clear($key);
                $request->session()->regenerate();

                return redirect()->intended('/admin/polls');
            }
            RateLimiter::hit($key, 60);
        }
        $error = RateLimiter::tooManyAttempts($key, 5) ? 'Повторите попытку через '.RateLimiter::availableIn($key).' сек.' : 'Неверный логин или пароль';

        return back()->withInput($request->only('login'))->withErrors(['login' => $error]);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}

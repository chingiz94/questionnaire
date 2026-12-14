<?php
namespace App\Http\Controllers;
use App\Models\{User,Category,Poll,Question,Link,Submission,Audit,ApiToken};
use App\Services\{Period,LinkService,PollService,Statistics,Export,Participation};
use App\Http\Requests\{PollRequest,LinkRequest,FilterRequest,CategoryRequest,LoginRequest,AnswerRequest,TokenRequest,StatusRequest};
use Illuminate\Support\Facades\{Auth,RateLimiter,DB};
use Illuminate\Http\Request;
class LoginController extends Controller {
public function store(LoginRequest $request){
$key='login:'.hash('sha256',mb_strtolower($request->login).'|'.$request->ip());
if(!RateLimiter::tooManyAttempts($key,5)){
if(Auth::attempt($request->validated())){
RateLimiter::clear($key); $request->session()->regenerate();
return redirect()->intended('/admin/polls');
}
RateLimiter::hit($key,60);
}
$error=RateLimiter::tooManyAttempts($key,5)?'Повторите попытку через '.RateLimiter::availableIn($key).' сек.':'Неверный логин или пароль';
return back()->withInput($request->only('login'))->withErrors(['login'=>$error]);
}
public function destroy(Request $request){
Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
return redirect('/admin/login');
}
}

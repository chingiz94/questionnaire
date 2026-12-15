<?php
namespace App\Http\Controllers;
use App\Models\{User,Category,Poll,Question,Link,Submission,Audit,ApiToken};
use App\Services\{Period,LinkService,PollService,Statistics,Export,Participation};
use App\Http\Requests\{PollRequest,LinkRequest,FilterRequest,CategoryRequest,LoginRequest,AnswerRequest,TokenRequest,StatusRequest};
use Illuminate\Support\Facades\{Auth,RateLimiter,DB};
use Illuminate\Http\Request;
class PublicController extends Controller {
public function show(Request $request,string $code,Participation $service){return $service->handle($request,$code);}
public function store(AnswerRequest $request,string $code,Participation $service){return $service->handle($request,$code);}
public function thanks(){abort_unless(session('finished'),404);return view('message',['message'=>'Спасибо за прохождение опроса']);}
}

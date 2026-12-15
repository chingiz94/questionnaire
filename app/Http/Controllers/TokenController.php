<?php
namespace App\Http\Controllers;
use App\Models\{User,Category,Poll,Question,Link,Submission,Audit,ApiToken};
use App\Services\{Period,LinkService,PollService,Statistics,Export,Participation};
use App\Http\Requests\{PollRequest,LinkRequest,FilterRequest,CategoryRequest,LoginRequest,AnswerRequest,TokenRequest,StatusRequest};
use Illuminate\Support\Facades\{Auth,RateLimiter,DB};
use Illuminate\Http\Request;
class TokenController extends Controller {
public function index(){return view('tokens',['items'=>ApiToken::latest('id')->get()]);}
public function store(TokenRequest $request){
$raw=bin2hex(random_bytes(32));
ApiToken::create(['name'=>$request->validated('name'),'digest'=>hash('sha256',$raw)]);
return back()->with('token',$raw);
}
public function destroy(ApiToken $token){$token->delete();return back()->with('success','Токен отозван');}
public function stats(Request $request,string $id,Statistics $service){
$raw=$request->bearerToken();
if(!$raw||!ApiToken::whereDigest($hash=hash('sha256',$raw))->exists())return response()->json(['message'=>'Unauthorized'],401);
$result=RateLimiter::attempt('api:'.$hash,60,function()use($id,$service){
$poll=Poll::find($id);
return $poll?response()->json($service->report($poll)):response()->json(['message'=>'Not found'],404);
});
return $result?:response()->json(['message'=>'Too many requests'],429);
}
}

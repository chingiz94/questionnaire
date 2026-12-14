<?php
namespace App\Http\Controllers;
use App\Models\{User,Category,Poll,Question,Link,Submission,Audit,ApiToken};
use App\Services\{Period,LinkService,PollService,Statistics,Export,Participation};
use App\Http\Requests\{PollRequest,LinkRequest,FilterRequest,CategoryRequest,LoginRequest,AnswerRequest,TokenRequest,StatusRequest};
use Illuminate\Support\Facades\{Auth,RateLimiter,DB};
use Illuminate\Http\Request;
class LinkController extends Controller {
public function index(Poll $poll){return view('links',['poll'=>$poll,'links'=>$poll->links()->latest('id')->get()]);}
public function store(LinkRequest $request,Poll $poll,LinkService $service){
$link=$service->create($poll,$request->validated());
return back()->with('success','Создана ссылка '.url($link->code));
}
public function toggle(Link $link){
abort_if($link->poll->trashed(),403);
$link->active=!$link->active; $link->save(); return back()->with('success','Статус ссылки изменён');
}
public function destroy(Link $link){
abort_if($link->poll->trashed(),403);
$link->delete();return back()->with('success','Ссылка удалена');
}
}

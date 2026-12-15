<?php
namespace App\Http\Controllers;
use App\Models\{User,Category,Poll,Question,Link,Submission,Audit,ApiToken};
use App\Services\{Period,LinkService,PollService,Statistics,Export,Participation};
use App\Http\Requests\{PollRequest,LinkRequest,FilterRequest,CategoryRequest,LoginRequest,AnswerRequest,TokenRequest,StatusRequest};
use Illuminate\Support\Facades\{Auth,RateLimiter,DB};
use Illuminate\Http\Request;
class ReportController extends Controller {
public function responses(FilterRequest $request,Poll $poll){
$items=Statistics::filtered($poll,$request->validated())->with(['link','answers.selections'])->latest('id')->paginate(20)->withQueryString();
return view('responses',compact('items','poll'));
}
public function export(FilterRequest $request,Poll $poll,Export $export){
return response()->streamDownload(fn()=>$export->write($poll,$request->validated(),fopen('php://output','wb')),'poll-'.$poll->id.'.csv',['Content-Type'=>'text/csv; charset=utf-8']);
}
public function exclude(Submission $submission){
abort_if($submission->link->poll->trashed(),403);
$submission->excluded=!$submission->excluded;$submission->save();
return back()->with('success',$submission->excluded?'Ответ исключён из статистики':'Ответ снова учитывается');
}
public function stats(FilterRequest $request,Poll $poll,Statistics $stats){
$filters=$request->safe()->only(['link_id','from','to']);
return view('stats',['poll'=>$poll,'report'=>$stats->report($poll,$filters)]);
}
public function audit(FilterRequest $request){
$query=Audit::with('user')->latest('id');
Period::filter($query,$request->validated(),'created_at');
foreach(['user_id','entity'] as $field)if($request->filled($field))$query->where($field,$request->input($field));
return view('audit',['users'=>User::all(),'entities'=>Audit::distinct()->pluck('entity'),'items'=>$query->paginate(20)->withQueryString()]);
}
}

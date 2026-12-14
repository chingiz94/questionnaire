<?php
namespace App\Http\Controllers;
use App\Models\{User,Category,Poll,Question,Link,Submission,Audit,ApiToken};
use App\Services\{Period,LinkService,PollService,Statistics,Export,Participation};
use App\Http\Requests\{PollRequest,LinkRequest,FilterRequest,CategoryRequest,LoginRequest,AnswerRequest,TokenRequest,StatusRequest};
use Illuminate\Support\Facades\{Auth,RateLimiter,DB};
use Illuminate\Http\Request;
class CategoryController extends Controller {
public function index(){return view('categories',['items'=>Category::withCount('polls')->orderBy('title')->get()]);}
public function store(CategoryRequest $request){Category::create($request->validated()); return back()->with('success','Категория создана');}
public function update(CategoryRequest $request,Category $category){$category->update($request->validated()); return back()->with('success','Категория обновлена');}
public function destroy(Category $category){
return DB::transaction(function() use ($category){
$locked=Category::lockForUpdate()->findOrFail($category->id);
if($count=$locked->polls()->withTrashed()->count())return back()->withErrors(['title'=>"Нельзя удалить категорию. В ней опросов с учётом удалённых — $count."]);
$locked->delete();return back()->with('success','Категория удалена');
});
}
}

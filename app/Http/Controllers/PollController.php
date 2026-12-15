<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterRequest;
use App\Http\Requests\PollRequest;
use App\Http\Requests\StatusRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollService;

class PollController extends Controller
{
    public function index(FilterRequest $request)
    {
        $archive = $request->is('admin/archive');
        $query = Poll::with('category')->withCount('submissions');
        if ($archive) {
            $query->onlyTrashed();
        }
        foreach (['category_id', 'status'] as $key) {
            if ($request->filled($key)) {
                $query->where($key, $request->input($key));
            }
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->search.'%');
        }
        $sort = $request->input('sort', 'new');
        $query->orderBy(in_array($sort, ['most', 'least']) ? 'submissions_count' : 'created_at', in_array($sort, ['old', 'least']) ? 'asc' : 'desc')->latest('id');

        return view('polls', ['items' => $query->paginate(10)->withQueryString(), 'categories' => Category::all(), 'archive' => $archive]);
    }

    public function show(Poll $poll)
    {
        return view('detail', ['poll' => $poll->load('category', 'questions.options')->loadCount('submissions')]);
    }

    public function edit(PollService $service, ?Poll $poll = null)
    {
        $poll ??= new Poll;

        return view('edit', ['poll' => $poll, 'categories' => Category::all(), 'questions' => $poll->exists ? $service->form($poll->load('questions.options')) : [], 'answered' => $poll->exists && $poll->submissions()->exists()]);
    }

    public function save(PollRequest $request, PollService $service, ?Poll $poll = null)
    {
        $result = $service->save($request->validated(), $poll);

        return redirect('/admin/polls/'.$result->id)->with('success', $poll ? 'Изменения сохранены' : 'Черновик создан');
    }

    public function copy(Poll $poll, PollService $service)
    {
        return redirect('/admin/polls/'.$service->copy($poll)->id)->with('success', 'Копия создана');
    }

    public function status(StatusRequest $request, Poll $poll, PollService $service)
    {
        $service->transition($poll, $request->validated('status'));

        return back()->with('success', 'Статус изменён');
    }

    public function destroy(Poll $poll)
    {
        $poll->delete();

        return redirect('/admin/polls')->with('success','Опрос удалён');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\LinkRequest;
use App\Models\Link;
use App\Models\Poll;
use App\Services\LinkService;

class LinkController extends Controller
{
    public function index(Poll $poll)
    {
        return view('links', ['poll' => $poll, 'links' => $poll->links()->latest('id')->get()]);
    }

    public function store(LinkRequest $request, Poll $poll, LinkService $service)
    {
        $link = $service->create($poll, $request->validated());

        return back()->with('success', 'Создана ссылка '.url($link->code));
    }

    public function toggle(Link $link)
    {
        abort_if($link->poll->trashed(), 403);
        $link->active = ! $link->active;
        $link->save();

        return back()->with('success', 'Статус ссылки изменён');
    }

    public function destroy(Link $link)
    {
        abort_if($link->poll->trashed(), 403);
        $link->delete();

        return back()->with('success', 'Ссылка удалена');
    }
}

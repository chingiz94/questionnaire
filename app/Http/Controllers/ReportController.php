<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterRequest;
use App\Models\Audit;
use App\Models\Poll;
use App\Models\Submission;
use App\Models\User;
use App\Services\Export;
use App\Services\Period;
use App\Services\Statistics;

class ReportController extends Controller
{
    public function responses(FilterRequest $request, Poll $poll)
    {
        $items = Statistics::filtered($poll, $request->validated())->with(['link', 'answers.selections'])->latest('id')->paginate(20)->withQueryString();

        return view('responses', compact('items', 'poll'));
    }

    public function export(FilterRequest $request, Poll $poll, Export $export)
    {
        return response()->streamDownload(fn () => $export->write($poll, $request->validated(), fopen('php://output', 'wb')), 'poll-'.$poll->id.'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function exclude(Submission $submission)
    {
        abort_if($submission->link->poll->trashed(), 403);
        $submission->excluded = ! $submission->excluded;
        $submission->save();

        return back()->with('success', $submission->excluded ? 'Ответ исключён из статистики' : 'Ответ снова учитывается');
    }

    public function stats(FilterRequest $request, Poll $poll, Statistics $stats)
    {
        $filters = $request->safe()->only(['link_id', 'from', 'to']);

        return view('stats', ['poll' => $poll, 'report' => $stats->report($poll, $filters)]);
    }

    public function audit(FilterRequest $request)
    {
        $query = Audit::with('user')->latest('id');
        Period::filter($query, $request->validated(), 'created_at');
        foreach (['user_id', 'entity'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        return view('audit', ['users' => User::all(), 'entities' => Audit::distinct()->pluck('entity'), 'items' => $query->paginate(20)->withQueryString()]);
    }
}

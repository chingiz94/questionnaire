<?php

namespace App\Services;

use App\Http\Requests\AnswerRequest;
use App\Models\Link;
use App\Models\Poll;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Participation
{
    private function message(string $message, int $status = 200)
    {
        return response()->view('message', compact('message'), $status);
    }

    public function handle(Request $request, string $code)
    {
        return DB::transaction(function () use ($request, $code) {
            $link = Link::withTrashed()->whereCode($code)->lockForUpdate()->firstOrFail();
            $poll = Poll::withTrashed()->lockForUpdate()->findOrFail($link->poll_id);
            abort_if($poll->status === 'draft', 404);
            if ($link->trashed() || $poll->trashed()) {
                return $this->message('Опрос больше не доступен', 410);
            }
            if (! $link->active || $link->expires_at?->lte(now())) {
                return $this->message('Ссылка недействительна', 403);
            }
            $early = $poll->starts_at?->isFuture();
            if ($poll->status === 'closed' || $early || $poll->ends_at?->lte(now())) {
                return $this->message('Опрос не проводится'.($early ? ' · Начало '.Period::show($poll->starts_at).' (Ташкент)' : ''), 403);
            }
            if ($link->exhausted()) {
                return $this->message('Лимит прохождений исчерпан', 403);
            }
            $browser = $request->cookie('poll_browser');
            if (! $browser) {
                $browser = bin2hex(random_bytes(32));
                Cookie::queue('poll_browser', $browser, 525600 * 5);
            }
            $hash = hash('sha256', $browser);
            if (Submission::whereLinkId($link->id)->whereBrowser($hash)->exists()) {
                return $this->message('Вы уже прошли этот опрос');
            }
            $poll->load('questions.options', 'category');
            if ($request instanceof AnswerRequest) {
                return $this->submit($request, $poll, $link, $hash);
            }
            $visit = 'opened_'.$link->id;
            if (! $request->cookie($visit)) {
                $link->increment('visits');
                Cookie::queue($visit, '1', 30);
            }
            $nonce = bin2hex(random_bytes(24));
            $forms = array_slice($request->session()->get('forms', []), -9, null, true);
            $forms[$nonce] = ['link' => $link->id, 'time' => now()->timestamp, 'snapshot' => $poll->questions->mapWithKeys(fn ($q) => [$q->id => ['prompt' => $q->text, 'options' => $q->options->pluck('text', 'id')->all()]])->all()];
            $request->session()->put('forms', $forms);

            return response()->view('survey', compact('poll', 'link', 'nonce'));
        }, 3);
    }

    private function submit(AnswerRequest $request, Poll $poll, Link $link, string $browser)
    {
        $input = $request->validate(['nonce' => 'required|string|size:48']);
        $nonce = $input['nonce'];
        $form = $request->session()->get('forms.'.$nonce);
        if (! $form || $form['link'] !== $link->id || Submission::whereNonce(hash('sha256', $nonce))->exists()) {
            throw ValidationException::withMessages(['nonce' => 'Форма устарела. Откройте ссылку ещё раз.']);
        }
        $data = $request->answersFor($poll);
        $duration = max(0, now()->timestamp - $form['time']);
        $submission = Submission::create(['link_id' => $link->id, 'browser' => $browser, 'nonce' => hash('sha256', $nonce), 'ip' => $request->ip(), 'agent' => mb_substr($request->userAgent() ?? '', 0, 4000), 'duration' => $duration, 'suspicious' => $duration < 2 * $poll->questions->count()]);
        foreach ($poll->questions as $q) {
            $value = $data['answers'][$q->id] ?? null;
            $snapshot = $form['snapshot'][$q->id];
            $answer = $submission->answers()->create(['question_id' => $q->id, 'prompt' => $snapshot['prompt'], 'skipped' => $value === null, 'score' => $q->type === 'scale' ? $value : null, 'body' => $q->type === 'text' ? $value : null]);
            foreach ($q->options as $option) {
                if (in_array($option->id, (array) $value)) {
                    $answer->selections()->create(['option_id' => $option->id, 'label' => $snapshot['options'][$option->id], 'other_text' => $option->is_other ? $data['other'][$q->id] : null]);
                }
            }
        }
        $link->increment('completed');
        $request->session()->forget('forms.'.$nonce);

        return redirect('/finished')->with('finished',true);
    }
}

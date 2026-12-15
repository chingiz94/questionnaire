<?php

namespace App\Console\Commands;

use App\Models\Link;
use App\Models\Poll;
use App\Services\LinkService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FakeResponses extends Command
{
    protected $signature = 'polls:fake-responses {poll} {count}';

    protected $description = 'Сгенерировать тестовые прохождения на отдельной ссылке';

    public function handle(LinkService $links): int
    {
        $poll = Poll::with('questions.options')->findOrFail($this->argument('poll'));
        $count = filter_var($this->argument('count'), FILTER_VALIDATE_INT);
        if ($count < 1 || $poll->status === 'draft' || $poll->questions->isEmpty()) {
            $this->error('Укажите опубликованный или закрытый опрос и положительное число.');

            return self::FAILURE;
        }
        $link = $links->create($poll, ['name' => 'Тестовые данные']);
        $link->active = false;
        $link->save();
        $size = max(1, min(400, intdiv(2000, $poll->questions->count())));
        for ($i = 0; $i < $count; $i += $size) {
            DB::transaction(fn () => $this->batch($poll, $link, min($size, $count - $i)));
        }
        $this->info("Добавлено прохождений — $count");

        return self::SUCCESS;
    }

    private function batch(Poll $poll, Link $link, int $n): void
    {
        $rows = [];
        $now = now();
        for ($i = 0; $i < $n; $i++) {
            $seconds = random_int(1, 600);
            $rows[] = ['link_id' => $link->id, 'browser' => bin2hex(random_bytes(32)), 'nonce' => bin2hex(random_bytes(32)), 'ip' => '192.0.2.'.random_int(1, 254), 'agent' => 'Demo', 'duration' => $seconds, 'suspicious' => $seconds < 2 * $poll->questions->count(), 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('submissions')->insert($rows);
        $ids = DB::table('submissions')->whereIn('nonce', array_column($rows, 'nonce'))->pluck('id');
        $answers = [];
        $questions = $poll->questions->keyBy('id');
        foreach ($ids as $id) {
            foreach ($questions as $q) {
                $skip = ! $q->required && random_int(1, 5) === 1;
                $answers[] = ['submission_id' => $id, 'question_id' => $q->id, 'prompt' => $q->text, 'skipped' => $skip, 'score' => ! $skip && $q->type === 'scale' ? random_int(1, $q->scale_max) : null, 'body' => ! $skip && $q->type === 'text' ? 'Пример ответа №'.$id : null];
            }
        }
        foreach (array_chunk($answers, 1000) as $chunk) {
            DB::table('answers')->insert($chunk);
        }
        $selections = [];
        foreach (DB::table('answers')->whereIn('submission_id', $ids)->where('skipped', false)->get(['id', 'question_id']) as $a) {
            $q = $questions[$a->question_id];
            if ($q->options->isEmpty()) {
                continue;
            }
            $num = $q->type === 'single' ? 1 : random_int($q->min_choices, $q->max_choices);
            foreach ($q->options->random($num) as $o) {
                $selections[] = ['answer_id' => $a->id, 'option_id' => $o->id, 'label' => $o->text, 'other_text' => $o->is_other ? 'Свой вариант №'.$a->id : null];
            }
        }
        foreach (array_chunk($selections, 1000) as $chunk) {
            DB::table('selections')->insert($chunk);
        }
        DB::table('links')->where('id', $link->id)->incrementEach(['visits' => $n, 'completed' => $n]);
    }
}

<?php

namespace App\Services;

use App\Models\Poll;

class Export
{
    public function write(Poll $poll, array $filters, $out): void
    {
        fwrite($out, "\xEF\xBB\xBF");
        $questions = $poll->questions()->with('options')->get();
        $header = ['ID', 'Ташкент', 'IP', 'User-Agent', 'Ссылка', 'Код', 'Длительность', 'Подозрительное', 'Исключено'];
        $others = [];
        foreach ($questions as $q) {
            $header[] = 'Вопрос '.$q->position;
            if ($others[$q->id] = $q->options->contains('is_other', true)) {
                $header[] = 'Другое '.$q->position;
            }
        }
        $this->row($out, $header);
        $rows = Statistics::filtered($poll, $filters)->with(['link', 'answers.selections'])->lazyById(max(1, min(150, intdiv(600, max(1, $questions->count())))));
        foreach ($rows as $item) {
            $link = $item->link;
            $data = [$item->id, Period::show($item->created_at, 'd.m.Y H:i:s'), $item->ip, $item->agent, $link->name.($link->trashed() ? ' (удалена)' : ''), $link->code, $item->elapsed(), $item->suspicious ? 'Да' : 'Нет', $item->excluded ? 'Да' : 'Нет'];
            $answers = $item->answers->keyBy('question_id');
            foreach ($questions as $q) {
                $a = $answers[$q->id];
                $data[] = $a->prompt.' — '.($a->skipped ? 'Пропуск' : $a->display());
                if ($others[$q->id]) {
                    $data[] = $a->selections->firstWhere('other_text', '!=', null)?->other_text;
                }
            }
            $this->row($out, $data);
        }
    }

    private function row($out, array $data): void
    {
        foreach ($data as &$field) {
            if (preg_match('/^[\s]*[=+@-]/u', (string) $field)) {
                $field = "'".$field;
            }
        }
        fputcsv($out, $data, ';', '"', '', "\r\n");
    }
}

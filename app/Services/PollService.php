<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PollService
{
    const FIELDS = ['type', 'required', 'min_choices', 'max_choices', 'scale_max'];

    public static function rules(): array
    {
        return [
            'questions' => 'required|array|list|min:1',
            'questions.*' => 'array:id,type,text,required,min_choices,max_choices,scale_max,options',
            'questions.*.id' => 'nullable|integer',
            'questions.*.type' => 'required|in:single,multiple,scale,text',
            'questions.*.text' => 'required|string|min:3|max:255',
            'questions.*.required' => 'sometimes|boolean',
            'questions.*.min_choices' => 'nullable|required_if:questions.*.type,multiple|integer|min:1|max:6|prohibited_unless:questions.*.type,multiple',
            'questions.*.max_choices' => 'nullable|required_if:questions.*.type,multiple|integer|gte:questions.*.min_choices|max:6|prohibited_unless:questions.*.type,multiple',
            'questions.*.scale_max' => 'nullable|required_if:questions.*.type,scale|integer|in:5,10|prohibited_unless:questions.*.type,scale',
            'questions.*.options' => ['required_if:questions.*.type,single,multiple', 'prohibited_unless:questions.*.type,single,multiple', 'array', 'list', function ($attr, $opts, $fail) {
                if (! $opts || ! is_array($opts)) {
                    return;
                }
                if (count($opts) < 2 || count($opts) > 6) {
                    $fail('Нужно от 2 до 6 вариантов.');
                }
                $texts = [];
                $other = 0;
                foreach ($opts as $o) {
                    if (! is_array($o) || ! is_string($o['text'] ?? null)) {
                        continue;
                    }
                    $texts[] = mb_strtolower(trim($o['text']));
                    if (! empty($o['is_other'])) {
                        $other++;
                        if ($o['text'] !== 'Другое') {
                            $fail('Для свободного варианта используйте «Другое».');
                        }
                    }
                }
                if (count(array_unique($texts)) !== count($texts) || $other > 1) {
                    $fail('Варианты должны быть уникальны.');
                }
            }],
            'questions.*.options.*' => 'array:id,text,is_other',
            'questions.*.options.*.id' => 'nullable|integer',
            'questions.*.options.*.text' => 'required|string|max:128',
            'questions.*.options.*.is_other' => 'sometimes|boolean',
        ];
    }

    public function form(Poll $poll): array
    {
        return $poll->questions->map(fn ($q) => $q->only(['id', 'text', ...self::FIELDS]) + ['options' => $q->options->map->only(['id', 'text', 'is_other'])->all()])->all();
    }

    public function save(array $data, ?Poll $existing = null): Poll
    {
        return DB::transaction(function () use ($data, $existing) {
            $poll = $existing ? Poll::lockForUpdate()->findOrFail($existing->id) : new Poll;
            $questions = $data['questions'];
            unset($data['questions']);
            foreach (['starts_at', 'ends_at'] as $field) {
                $data[$field] = isset($data[$field]) ? Period::utc((string) $data[$field].($data[$field] instanceof \DateTimeInterface ? ' UTC' : '')) : null;
            }
            foreach ($questions as $i => $row) {
                if ($row['type'] === 'multiple' && $row['max_choices'] > count($row['options'])) {
                    throw ValidationException::withMessages(["questions.$i.max_choices" => 'Максимум превышает число вариантов.']);
                }
            }
            $poll->fill($data);
            $draft = ! $existing || $poll->status === 'draft';
            if (! $draft) {
                $this->assertEditable($poll, $questions);
            }
            $poll->save();
            if ($draft) {
                foreach ($poll->questions()->with('options')->get() as $q) {
                    foreach ($q->options as $option) {
                        $option->delete();
                    }
                    $q->delete();
                }
            }
            foreach ($questions as $i => $row) {
                $q = $draft ? new Question : $poll->questions->find($row['id']);
                $q->fill(Arr::only($row, ['text', ...self::FIELDS]) + ['required' => true]);
                $q->position = $i + 1;
                $poll->questions()->save($q);
                // Temporarily free unique labels for swaps inside the same transaction.
                if (! $draft) {
                    foreach ($row['options'] ?? [] as $o) {
                        $old = $q->options->find($o['id']);
                        if ($old->text !== $o['text']) {
                            DB::table('options')->where('id', $old->id)->update(['text' => bin2hex(random_bytes(32))]);
                        }
                    }
                }
                foreach ($row['options'] ?? [] as $j => $o) {
                    $values = ['position' => $j + 1, 'text' => $o['text'], 'is_other' => $o['is_other'] ?? false];
                    if ($draft) {
                        $q->options()->create($values);
                    } else {
                        $q->options->find($o['id'])->update($values);
                    }
                }
            }

            return $poll;
        });
    }

    private function assertEditable(Poll $poll, array $rows): void
    {
        $poll->load('questions.options');
        $answered = $poll->submissions()->exists();
        $reject = fn () => throw ValidationException::withMessages(['questions' => 'Структуру опубликованного опроса менять нельзя. Создайте копию.']);
        if (($answered && $poll->isDirty('category_id')) || count($rows) !== $poll->questions->count()) {
            $reject();
        }
        $seen = [];
        foreach ($rows as $i => $row) {
            $id = (int) ($row['id'] ?? 0);
            $q = $poll->questions->find($id);
            if (! $q || isset($seen[$id]) || ($answered && $q->position !== $i + 1)) {
                $reject();
            }
            $seen[$id] = true;
            foreach (array_slice(self::FIELDS, 1) as $key) {
                if ((int) ($row[$key] ?? ($key === 'required' ? 1 : 0)) !== (int) $q->$key) {
                    $reject();
                }
            }
            if ($row['type'] !== $q->type || count($row['options'] ?? []) !== $q->options->count()) {
                $reject();
            }
            foreach ($row['options'] ?? [] as $j => $o) {
                $old = $q->options[$j];
                if ((int) ($o['id'] ?? 0) !== $old->id || (bool) ($o['is_other'] ?? false) !== $old->is_other) {
                    $reject();
                }
            }
        }
    }

    public function transition(Poll $poll, string $status): void
    {
        DB::transaction(function () use ($poll, $status) {
            $poll = Poll::lockForUpdate()->findOrFail($poll->id);
            if ($status === 'published' && ($poll->status === 'draft' || ($poll->status === 'closed' && ! $poll->ends_at?->isPast()))) {
                $poll->load('questions.options');
                $form = $this->form($poll);
                Validator::make(['questions' => $form], self::rules())->validate();
                foreach ($form as $row) {
                    if ($row['type'] === 'multiple' && $row['max_choices'] > count($row['options'])) {
                        throw ValidationException::withMessages(['questions' => 'Максимум превышает число вариантов.']);
                    }
                }
            } elseif ($status !== 'closed' || $poll->status !== 'published') {
                throw ValidationException::withMessages(['status' => 'Такой переход статуса недоступен. Проверьте дату окончания.']);
            }
            $poll->status = $status;
            $poll->save();
        });
    }

    public function copy(Poll $poll): Poll
    {
        return DB::transaction(function () use ($poll) {
            $poll = Poll::lockForUpdate()->findOrFail($poll->id);
            $poll->load('questions.options');
            for ($i = 1; ; $i++) {
                $suffix = $i === 1 ? ' (копия)' : " (копия $i)";
                $title = mb_substr($poll->title, 0, 255 - mb_strlen($suffix)).$suffix;
                if (! Poll::withTrashed()->whereTitle($title)->exists()) {
                    break;
                }
            }

            return $this->save(['title' => $title, 'questions' => $this->form($poll)] + $poll->only(['description', 'category_id', 'starts_at', 'ends_at']));
        });
    }
}

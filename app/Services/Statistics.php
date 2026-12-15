<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Submission;
use Illuminate\Support\Facades\DB;

class Statistics
{
    public static function filtered(Poll $poll, array $filters)
    {
        $query = Submission::whereIn('link_id', $poll->links()->withTrashed()->select('id'));
        Period::filter($query, $filters, 'submissions.created_at');
        if (! empty($filters['link_id'])) {
            $query->where('link_id', $filters['link_id']);
        }
        if (! empty($filters['suspicious'])) {
            $query->where('suspicious', true);
        }

        return $query;
    }

    public static function percent(array $counts): array
    {
        $total = array_sum($counts);
        if (! $total) {
            return $counts;
        }
        $parts = $remainders = [];
        foreach ($counts as $i => $count) {
            $parts[$i] = intdiv(100 * $count, $total);
            $remainders[$i] = (100 * $count) % $total;
        }
        // PHP stable sorting preserves option order for equal remainders.
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, 100 - array_sum($parts)) as $i) {
            $parts[$i]++;
        }

        return $parts;
    }

    public static function word(int $n): string
    {
        if ($n % 100 >= 11 && $n % 100 <= 14) {
            return 'ответов';
        }

        return match ($n % 10) {
            1 => 'ответ',2,3,4 => 'ответа',default => 'ответов'
        };
    }

    private function recent($query, string $field)
    {
        $ranked = $query->whereNotNull($field)->selectRaw("question_id, $field as value_text, ROW_NUMBER() OVER(PARTITION BY question_id ORDER BY submissions.created_at DESC, submissions.id DESC) AS rn");

        return DB::query()->fromSub($ranked, 'recent')->where('rn', '<=', 10)->orderBy('rn')->get()->groupBy('question_id');
    }

    private function median(array $dist, int $n): ?float
    {
        if (! $n) {
            return null;
        }
        $seen = 0;
        $sum = 0;
        foreach ($dist as $value => $count) {
            foreach ([intdiv($n + 1, 2), intdiv($n + 2, 2)] as $rank) {
                if ($rank > $seen && $rank <= $seen + $count) {
                    $sum += $value;
                }
            }
            $seen += $count;
        }

        return $sum / 2;
    }

    public function report(Poll $poll, array $filters = []): array
    {
        $poll->load('questions.options');
        $sub = self::filtered($poll, $filters)->where('excluded', false);
        $total = $sub->count();
        $answers = (clone $sub)->toBase()->join('answers', 'answers.submission_id', '=', 'submissions.id')->where('skipped', false);
        $summary = (clone $answers)->selectRaw('question_id, COUNT(*) AS n, AVG(score) AS mean')->groupBy('question_id')->get()->keyBy('question_id');
        $scales = (clone $answers)->whereNotNull('score')->selectRaw('question_id,score,COUNT(*) AS n')->groupBy('question_id', 'score')->get()->groupBy('question_id');
        $texts = $this->recent(clone $answers, 'body');
        $choices = $answers->join('selections', 'selections.answer_id', '=', 'answers.id');
        $counts = (clone $choices)->selectRaw('option_id,COUNT(*) AS n')->groupBy('option_id')->pluck('n', 'option_id');
        $other = $this->recent($choices, 'other_text');
        $questions = [];
        foreach ($poll->questions as $q) {
            $n = (int) ($summary[$q->id]->n ?? 0);
            $item = $q->only('id', 'type', 'text') + ['answered' => $n];
            if (! $q->required) {
                $item['skipped'] = $total - $n;
            }
            if ($q->type === 'scale') {
                $dist = array_fill(1, $q->scale_max, 0);
                foreach ($scales[$q->id] ?? [] as $row) {
                    $dist[$row->score] = (int) $row->n;
                }
                $item += ['average' => $n ? round($summary[$q->id]->mean, 2) : null, 'median' => $this->median($dist, $n), 'distribution' => $dist];
            } elseif ($q->type === 'text') {
                $item['latest'] = ($texts[$q->id] ?? collect())->pluck('value_text')->all();
            } else {
                $votes = $q->options->map(fn ($o) => (int) ($counts[$o->id] ?? 0))->all();
                $pct = $q->type === 'single' ? self::percent($votes) : array_map(fn ($c) => $n ? (int) round(100 * $c / $n) : 0, $votes);
                foreach ($q->options as $i => $o) {
                    $entry = $o->only('id', 'text') + ['count' => $votes[$i], 'percent' => $pct[$i]];
                    if ($o->is_other) {
                        $entry['latest'] = ($other[$q->id] ?? collect())->pluck('value_text')->all();
                    }
                    $item['options'][] = $entry;
                }
            }
            $questions[] = $item;
        }

        return ['poll' => $poll->only('id','title','status') + ['responses_count' => $total], 'questions' => $questions];
    }
}

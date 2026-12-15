<?php

namespace App\Http\Requests;

use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AnswerRequest extends FormRequest
{
    public function answersFor(Poll $poll): array
    {
        $ids = $poll->questions->pluck('id')->implode(',');
        $rules = ['answers' => ["array:$ids"], 'other' => ["array:$ids"]];
        foreach ($poll->questions as $q) {
            $key = 'answers.'.$q->id;
            $rules[$key] = [$q->required ? 'required' : 'nullable', ...match ($q->type) {
                'single' => ['integer', Rule::in($q->options->modelKeys())],
                'multiple' => ['array', 'list', 'min:'.$q->min_choices, 'max:'.$q->max_choices],
                'scale' => ['integer', 'between:1,'.$q->scale_max],
                'text' => ['string', 'max:500']
            }];
            if ($q->type === 'multiple') {
                $rules[$key.'.*'] = ['integer', 'distinct', Rule::in($q->options->modelKeys())];
            }
            $other = $q->options->firstWhere('is_other', true);
            $chosen = $other && in_array($other->id, (array) $this->input($key));
            $rules['other.'.$q->id] = $chosen ? 'required|string|max:100' : 'prohibited';
        }

        return Validator::make($this->all(), $rules)->validate();
    }
}

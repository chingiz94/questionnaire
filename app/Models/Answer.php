<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    public $timestamps = false;

    protected $fillable = ['question_id', 'prompt', 'body', 'score', 'skipped'];

    public function selections()
    {
        return $this->hasMany(Selection::class);
    }

    public function display(): string
    {
        return $this->body ?? $this->score ?? $this->selections->pluck('label')->implode(' | ');
    }
}

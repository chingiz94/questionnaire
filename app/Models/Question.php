<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = ['type', 'text', 'position', 'required', 'min_choices', 'max_choices', 'scale_max'];

    protected $casts = ['required' => 'boolean'];

    public function options()
    {
        return $this->hasMany(Option::class)->orderBy('position');
    }
}

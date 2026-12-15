<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Selection extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = ['option_id', 'label', 'other_text'];
}

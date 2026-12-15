<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Option extends Model
{
    protected $fillable = ['text', 'position', 'is_other'];

    protected $casts = ['is_other' => 'boolean'];
}

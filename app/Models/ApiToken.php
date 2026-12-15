<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    protected $fillable = ['digest', 'name'];

    protected $hidden = ['digest'];
}

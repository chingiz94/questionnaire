<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $fillable = ['browser', 'nonce', 'ip', 'agent', 'duration', 'suspicious', 'link_id'];

    public function link()
    {
        return $this->belongsTo(Link::class)->withTrashed();
    }

    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    public function elapsed(): string
    {
        return sprintf('%02d:%02d', intdiv($this->duration, 60), $this->duration % 60);
    }
}

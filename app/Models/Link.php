<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Link extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'quota', 'expires_at'];

    protected $casts = ['expires_at' => 'datetime', 'active' => 'boolean'];

    public function poll()
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function exhausted(): bool
    {
        return $this->quota !== null && $this->completed >= $this->quota;
    }

    public function state(): string
    {
        return match (true) {
            ! $this->active => 'Неактивна',$this->expires_at?->isPast() => 'Истёк срок',$this->exhausted() => 'Лимит исчерпан',default => 'Активна'
        };
    }
}

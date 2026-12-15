<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use SoftDeletes;

    const LABELS = ['draft' => 'Черновик', 'published' => 'Опубликован', 'closed' => 'Закрыт'];

    protected $fillable = ['category_id', 'title', 'description', 'starts_at', 'ends_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    public function links()
    {
        return $this->hasMany(Link::class);
    }

    public function submissions()
    {
        return $this->hasManyThrough(Submission::class, Link::class)->withTrashedParents();
    }
}

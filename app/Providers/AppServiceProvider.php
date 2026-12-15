<?php

namespace App\Providers;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Link;
use App\Models\Option;
use App\Models\Poll;
use App\Models\Question;
use App\Models\Submission;
use App\Services\AuditObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('answers', fn ($request) => Limit::perMinute(10)->by($request->ip()));
        Blade::if('manager', fn () => auth()->user()?->isAdmin());
        foreach ([Category::class, Poll::class, Question::class, Option::class, Link::class, Submission::class, ApiToken::class] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}

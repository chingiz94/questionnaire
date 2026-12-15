<?php
namespace App\Providers;
use App\Models\{Category,Poll,Question,Option,Link,Submission,ApiToken};
use App\Services\AuditObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
class AppServiceProvider extends ServiceProvider {
public function boot():void{
        \Illuminate\Support\Facades\RateLimiter::for("answers",fn($request)=>\Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by($request->ip()));
Blade::if('manager',fn()=>auth()->user()?->isAdmin());
foreach([Category::class,Poll::class,Question::class,Option::class,Link::class,Submission::class,ApiToken::class] as $model) $model::observe(AuditObserver::class);
}
}

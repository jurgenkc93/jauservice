<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Support\Audit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Memory\MemoryIndex::class, \App\Services\Memory\SimulatedIndex::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-catalog', fn (\App\Models\User $user) => $user->isSuperadmin());
        Gate::define('manage-quotes', fn (\App\Models\User $user) => $user->isSuperadmin());
        \Illuminate\Support\Facades\RateLimiter::for('login',function($request){
            $account=hash('sha256',is_string($request->input('email'))?mb_strtolower(trim($request->input('email'))):'[invalid]');
            return [\Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('account:'.$account),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by('ip:'.$request->ip())];
        });
        Event::listen(\Illuminate\Auth\Events\Login::class,fn ($e) => Audit::write('auth.session.started',['actor_id'=>$e->user->id]));
        Event::listen(\Illuminate\Auth\Events\Failed::class,fn ($e) => Audit::write('auth.credentials.rejected',[], 'warning'));
        Event::listen(\Illuminate\Auth\Events\Logout::class,function ($e) {
            request()->attributes->set('audit_actor_id',$e->user?->id);
            Audit::write('auth.session.ended',['actor_id'=>$e->user?->id]);
        });
        $commands = ['mail:test','migrate','migrate:status','db:seed','app:admin','app:superadmin','app:database-check','app:key-check','app:production-prepare','config:cache','config:clear','route:cache','route:clear','view:cache'];
        Event::listen(\Illuminate\Console\Events\CommandStarting::class,function ($e) use ($commands) {
            if (in_array($e->command,$commands,true)) Audit::write('console.started',['command'=>$e->command]);
        });
        Event::listen(\Illuminate\Console\Events\CommandFinished::class,function ($e) use ($commands) {
            if (in_array($e->command,$commands,true)) Audit::write('console.finished',['command'=>$e->command,'exit_code'=>$e->exitCode],$e->exitCode ? 'error':'info');
        });
    }
}

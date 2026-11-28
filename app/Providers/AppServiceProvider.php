<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Log;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if(Schema::hasTable('categories')){
            $categories = Category::all();
            View::share(['categories' => $categories]);
        }
        if(Schema::hasTable('tags')){
            $tags = Tag::all();
            View::share(['tags' => $tags]);
        }
        Event::listen(Login::class, function ($event) {
        Log::info('Login riuscito', ['user_id' => $event->user->id, 'ip' => request()->ip()]);
        });

        Event::listen(Failed::class, function ($event) {
            Log::warning('Login fallito', ['email' => $event->credentials['email'] ?? null, 'ip' => request()->ip()]);
        });

        Event::listen(Logout::class, function ($event) {
            Log::info('Logout', ['user_id' => $event->user->id ?? null, 'ip' => request()->ip()]);
        });

        Event::listen(Registered::class, function ($event) {
            Log::info('Registrazione', ['user_id' => $event->user->id, 'ip' => request()->ip()]);
        });
        }
}

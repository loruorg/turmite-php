<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Turmite\TurmiteClient;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TurmiteClient::class, fn () => new TurmiteClient(
            config('services.turmite.url'),
            config('services.turmite.key'),
        ));
    }
}

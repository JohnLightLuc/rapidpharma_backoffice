<?php

namespace App\Api;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class ApiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Auth::provider('api', fn ($app) => $app->make(ApiUserProvider::class));
    }
}

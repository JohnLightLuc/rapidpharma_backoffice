<?php

namespace App\Api;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class ApiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Auth::provider('api', fn ($app) => $app->make(ApiUserProvider::class));

        // Dates ISO de l'API : @jour($date) et @jourheure($date), « — » si la date est vide.
        Blade::directive('jour', fn ($date) => "<?php echo \\App\\Api\\ApiServiceProvider::format({$date}, 'd/m/Y'); ?>");
        Blade::directive('jourheure', fn ($date) => "<?php echo \\App\\Api\\ApiServiceProvider::format({$date}, 'd/m/Y H:i'); ?>");
    }

    public static function format(?string $date, string $format): string
    {
        return $date ? Carbon::parse($date)->setTimezone(config('app.timezone'))->format($format) : '—';
    }
}

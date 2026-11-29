<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Blade::directive(
            'rupiah',
            fn($value) => "<?php echo 'Rp'.number_format((int) ($value), 0, ',', '.'); ?>",
        );
        RateLimiter::for(
            'login',
            fn(Request $r) => [
                Limit::perMinute(30)->by('ip:' . $r->ip()),
                Limit::perMinute(5)->by(
                    'login:' .
                        hash('sha256', strtolower((string) $r->string('email')) . '|' . $r->ip()),
                ),
            ],
        );
    }
}

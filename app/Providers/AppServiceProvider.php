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
        RateLimiter::for('profile-write', fn (Request $r) => [
            Limit::perMinute(6)->by('profile-minute:'.$r->user()->id),
            Limit::perHour(30)->by('profile-hour:'.$r->user()->id),
        ]);
        RateLimiter::for('profile-email', fn (Request $r) => [
            Limit::perMinutes(15, 3)->by('profile-email-window:'.$r->user()->id),
            Limit::perDay(12)->by('profile-email-day:'.$r->user()->id),
        ]);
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

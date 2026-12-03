<?php

return [
    'captcha' => env('LUNASKU_CAPTCHA', env('APP_ENV') === 'production' ? 'turnstile' : 'math'),
    'turnstile_site_key' => env('TURNSTILE_SITE_KEY'),
    'turnstile_secret_key' => env('TURNSTILE_SECRET_KEY'),
    'reminders_enabled' => env('LUNASKU_REMINDERS_ENABLED', false),
];

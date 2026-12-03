<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class LoginCaptcha
{
    public function mode(): string
    {
        // Never permit a local challenge or a bypass in production/staging.
        return app()->environment('local', 'testing') && config('lunasku.captcha') === 'math'
            ? 'math' : 'turnstile';
    }

    public function prepare(Request $request): array
    {
        $mode = $this->mode();
        $ready = $mode === 'math' || (filled(config('lunasku.turnstile_site_key')) && filled(config('lunasku.turnstile_secret_key')));
        $a = $b = null;
        if ($mode === 'math') {
            $a = random_int(2, 12);
            $b = random_int(2, 12);
            $request->session()->put('lunasku.captcha', ['answer' => $a + $b, 'expires' => now()->addMinutes(5)->timestamp]);
        }
        return compact('mode', 'ready', 'a', 'b');
    }

    public function verify(Request $request): void
    {
        if ($this->mode() === 'math') {
            $challenge = $request->session()->pull('lunasku.captcha');
            $answer = $request->input('captcha');
            if (is_array($challenge) && $challenge['expires'] >= now()->timestamp && is_string($answer)
                && ctype_digit($answer) && (int) $answer === $challenge['answer']) {
                return;
            }
        } else {
            $token = $request->input('cf-turnstile-response');
            $secret = config('lunasku.turnstile_secret_key');
            if (is_string($token) && strlen($token) <= 2048 && $token !== '' && filled($secret)
                && filled(config('lunasku.turnstile_site_key'))) {
                try {
                    $response = Http::asForm()->connectTimeout(3)->timeout(6)->post(
                        'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                        ['secret' => $secret, 'response' => $token, 'remoteip' => $request->ip()]
                    );
                    if ($response->successful() && $response->json('success') === true) {
                        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
                        if (app()->environment('local', 'testing') || ($host && strcasecmp((string) $response->json('hostname'), $host) === 0 && $response->json('action') === 'auth')) {
                            return;
                        }
                    }
                } catch (\Throwable) {
                    // Fail closed; never log the challenge token or secret.
                }
            }
        }
        throw ValidationException::withMessages(['captcha' => 'Verifikasi keamanan gagal. Muat ulang halaman dan coba kembali.']);
    }
}

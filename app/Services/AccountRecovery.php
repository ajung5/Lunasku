<?php

namespace App\Services;

use App\Mail\PasswordRecoveryMail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class AccountRecovery
{
    public static function baseUrl(): ?string
    {
        $url = rtrim((string) config('app.url'), '/');
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !is_array($parts) || empty($parts['host'])
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }
        if (!app()->environment('local', 'testing') && ($parts['scheme'] !== 'https'
            || !in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'sendmail', 'ses', 'postmark', 'resend', 'mailgun'], true))) {
            return null;
        }
        return $url;
    }

    public static function revoke(User $user): void
    {
        Password::broker('users')->deleteToken($user);
    }

    public function send(string $email): void
    {
        $base = self::baseUrl();
        if ($base === null) {
            Log::warning('LunasKU recovery mail configuration unavailable.');
            return;
        }
        $issued = DB::transaction(function () use ($email) {
            $user = User::where('email', $email)->lockForUpdate()->first();
            $broker = Password::broker('users');
            if (!$user || $broker->getRepository()->recentlyCreatedToken($user)) {
                return null;
            }
            return [$user, $broker->createToken($user)];
        });
        if (!$issued) {
            return;
        }
        [$user, $token] = $issued;
        $url = $base.route('password.reset', ['token' => $token, 'email' => $user->email], false);
        try {
            Mail::to($user->email)->send(new PasswordRecoveryMail($url, (int) config('auth.passwords.users.expire')));
        } catch (\Throwable) {
            DB::transaction(function () use ($user, $token) {
                $current = User::whereKey($user->id)->lockForUpdate()->first();
                if ($current && Password::broker('users')->tokenExists($current, $token)) {
                    self::revoke($current);
                }
            });
            Log::warning('LunasKU recovery mail delivery failed. Check mail transport.');
        }
    }

    public function reset(string $email, string $token, string $password): bool
    {
        $user = DB::transaction(function () use ($email, $token, $password) {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (!$user || !Password::broker('users')->tokenExists($user, $token)) {
                return null;
            }
            $user->password = $password;
            $user->temporary_until = null;
            $user->auth_version++;
            $user->setRememberToken(Str::random(60));
            $user->save();
            self::revoke($user);
            // CurrentSession rejects any existing session with the previous auth_version.
            return $user;
        });
        if (!$user) {
            return false;
        }
        event(new PasswordReset($user));
        return true;
    }
}

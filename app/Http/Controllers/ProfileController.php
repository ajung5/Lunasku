<?php

namespace App\Http\Controllers;

use App\Mail\VerifyProfileEmailMail;
use App\Models\User;
use App\Services\AccountRecovery;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProfileController extends Controller
{
    private const EMAIL_MINUTES = 30;

    public function edit(Request $request)
    {
        return response()->view('profile.edit', ['user' => $request->user()])
            ->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        DB::transaction(function () use ($request, $data) {
            $user = $this->lockedUser($request);
            $user->name = $data['name'];
            $user->save();
        });
        return to_route('profile.edit')->with('status', 'Nama profil berhasil diperbarui.');
    }

    public function requestEmail(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|email|max:254',
            'current_password' => 'required|string|max:255',
        ]);
        $email = strtolower(trim($data['email']));
        $base = AccountRecovery::baseUrl();
        if ($base === null) {
            throw ValidationException::withMessages(['email' => 'Layanan verifikasi email belum tersedia. Hubungi administrator.']);
        }
        $token = DB::transaction(function () use ($request, $data, $email) {
            $user = $this->lockedUser($request);
            $this->checkPassword($user, $data['current_password']);
            $this->checkEmail($user, $email);
            return Crypt::encryptString(json_encode([
                'purpose' => 'lunasku.profile.email.v1',
                'id' => (string) $user->id,
                'old' => $user->email,
                'new' => $email,
                'version' => (int) $user->auth_version,
                'expires' => now()->addMinutes(self::EMAIL_MINUTES)->timestamp,
            ], JSON_THROW_ON_ERROR));
        });
        $url = $base.route('profile.email.confirm', ['token' => $token], false);
        try {
            Mail::to($email)->send(new VerifyProfileEmailMail($url, self::EMAIL_MINUTES));
        } catch (\Throwable) {
            Log::warning('LunasKU profile email verification delivery failed.');
            throw ValidationException::withMessages(['email' => 'Email verifikasi gagal dikirim. Coba kembali nanti.']);
        }
        return to_route('profile.edit')->with('status', 'Tautan verifikasi dikirim ke email baru. Email lama tetap berlaku sampai verifikasi selesai.');
    }

    public function confirmForm(Request $request)
    {
        $token = $request->query('token');
        $data = $this->decode($request->user(), $token);
        return response()->view('profile.confirm-email', ['email' => $data['new'], 'token' => $token])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function confirmEmail(Request $request)
    {
        $data = $request->validate(['token' => 'required|string|max:4096', 'current_password' => 'required|string|max:255']);
        try {
            $user = DB::transaction(function () use ($request, $data) {
                $user = $this->lockedUser($request);
                $this->checkPassword($user, $data['current_password']);
                $payload = $this->decode($user, $data['token']);
                $this->checkEmail($user, $payload['new']);
                // The broker is keyed by email. Remove both old and new address tokens.
                AccountRecovery::revoke($user);
                $user->email = $payload['new'];
                $user->email_verified_at = now();
                $this->rotateCredentials($user);
                AccountRecovery::revoke($user);
                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email baru sudah digunakan akun lain.']);
        }
        $this->renewSession($request, $user);
        return to_route('profile.edit')->with('status', 'Email baru terverifikasi. Gunakan email baru untuk masuk berikutnya. Sesi lain telah dicabut.');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|max:255',
            'password' => 'required|string|min:12|max:64|confirmed',
        ]);
        $user = DB::transaction(function () use ($request, $data) {
            $user = $this->lockedUser($request);
            $this->checkPassword($user, $data['current_password']);
            if (strlen($data['password']) > 72 || str_contains($data['password'], "\0") || Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages(['password' => 'Pilih password baru yang berbeda, maksimal 72 byte.']);
            }
            $user->password = Hash::make($data['password']);
            $this->rotateCredentials($user);
            AccountRecovery::revoke($user);
            return $user;
        });
        $this->renewSession($request, $user);
        return to_route('profile.edit')->with('status', 'Password berhasil diperbarui. Sesi lain telah dicabut.');
    }

    private function lockedUser(Request $request): User
    {
        $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless(!$user->temporary_until && (int) $user->auth_version === $request->session()->get('auth_version'), 403);
        return $user;
    }

    private function checkPassword(User $user, string $password): void
    {
        if (!Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Password saat ini tidak sesuai.']);
        }
    }

    private function checkEmail(User $user, string $email): void
    {
        if (strtolower($user->email) === $email) {
            throw ValidationException::withMessages(['email' => 'Masukkan alamat email yang berbeda.']);
        }
        if (User::whereRaw('LOWER(email) = ?', [$email])->where('id', '<>', $user->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Alamat email sudah digunakan.']);
        }
    }

    private function decode(User $user, mixed $token): array
    {
        abort_unless(is_string($token) && strlen($token) <= 4096, 403, 'Tautan verifikasi tidak valid.');
        try {
            $data = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
        } catch (DecryptException | \JsonException) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }
        abort_unless(is_array($data)
            && ($data['purpose'] ?? null) === 'lunasku.profile.email.v1'
            && ($data['id'] ?? null) === (string) $user->id
            && ($data['old'] ?? null) === $user->email
            && ($data['version'] ?? null) === (int) $user->auth_version
            && is_string($data['new'] ?? null)
            && is_int($data['expires'] ?? null)
            && $data['expires'] > now()->timestamp, 403, 'Tautan verifikasi tidak valid atau sudah kedaluwarsa.');
        return $data;
    }

    private function rotateCredentials(User $user): void
    {
        $user->auth_version++;
        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    private function renewSession(Request $request, User $user): void
    {
        Auth::guard('web')->setUser($user);
        $request->session()->put('auth_version', (int) $user->auth_version);
        $request->session()->regenerate(true);
    }
}

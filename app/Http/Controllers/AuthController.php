<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoginCaptcha;
use App\Services\AccountRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show(Request $request, LoginCaptcha $captcha)
    {
        return response()->view('auth.login', $captcha->prepare($request))->header('Cache-Control', 'no-store, private');
    }

    public function login(Request $request, LoginCaptcha $captcha)
    {
        $captcha->verify($request);
        $input = $request->validate([
            'email' => 'required|email|max:254',
            'password' => 'required|string|max:255',
        ]);
        $input['email'] = strtolower($input['email']);
        if (!Auth::attempt($input)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }
        if (Auth::user()->temporary_until?->isPast()) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Password sementara kedaluwarsa. Hubungi Admin.',
            ]);
        }
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $request->user()->auth_version);

        return redirect()->route($request->user()->temporary_until ? 'password.edit' : 'dashboard');
    }

    public function change(Request $request)
    {
        $values = $request->validate(['password' => 'required|string|min:12|max:64|confirmed']);
        DB::transaction(function () use ($request, $values) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless(
                $user->temporary_until?->isFuture() &&
                    (int) $user->auth_version === $request->session()->get('auth_version'),
                403,
            );
            if (
                strlen($values['password']) > 72 ||
                Hash::check($values['password'], $user->password)
            ) {
                throw ValidationException::withMessages([
                    'password' => 'Pilih password baru yang berbeda, maksimal 72 byte.',
                ]);
            }
            $user->password = $values['password'];
            $user->temporary_until = null;
            $user->auth_version++;
            $user->save();
            AccountRecovery::revoke($user);
            $request->session()->put('auth_version', (int) $user->auth_version);
        });
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Password baru tersimpan.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\AccountRecovery;
use App\Services\LoginCaptcha;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class PasswordRecoveryController extends Controller
{
    public function requestForm(Request $request, LoginCaptcha $captcha)
    {
        return response()->view('auth.forgot-password', $captcha->prepare($request))->header('Cache-Control', 'no-store, private');
    }

    public function send(Request $request, LoginCaptcha $captcha, AccountRecovery $recovery)
    {
        $captcha->verify($request);
        $data = $request->validate(['email' => 'required|email|max:254']);
        $recovery->send(strtolower(trim($data['email'])));
        return back()->with('status', 'Jika email terdaftar, tautan reset akan dikirim. Periksa kotak masuk atau spam.');
    }

    public function resetForm(Request $request, string $token)
    {
        return response()->view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request, AccountRecovery $recovery)
    {
        $data = $request->validate([
            'email' => 'required|email|max:254', 'token' => 'required|string|max:255',
            'password' => 'required|string|min:12|max:64|confirmed',
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Password maksimal 72 byte.']);
        }
        if (!$recovery->reset(strtolower(trim($data['email'])), $data['token'], $data['password'])) {
            throw ValidationException::withMessages(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('login')->with('status', 'Password berhasil diperbarui. Silakan masuk kembali.');
    }
}

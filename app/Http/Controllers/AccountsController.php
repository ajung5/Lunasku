<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountsController extends Controller
{
    public function index()
    {
        return view('admin.users', ['users' => User::where('role', 'user')->orderBy('name')->paginate(\App\Services\References::pageSize())->withQueryString()]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower($request->string('email')->trim()->toString())]);
        $values = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:254|unique:users,email']);
        $user = new User($values);
        $user->role = 'user';

        return $this->issue($user);
    }

    public function reset(User $account)
    {
        abort_unless($account->role === 'user', 403);

        return DB::transaction(fn () => $this->issue(User::where('role', 'user')->lockForUpdate()->findOrFail($account->id)));
    }

    private function issue(User $user)
    {
        $secret = Str::random(20);
        $user->password = $secret;
        $user->temporary_until = now()->addDay();
        $user->auth_version = (int) $user->auth_version + 1;
        $user->save();

        return redirect()->route('admin.credentials')->with('issued', Crypt::encryptString(json_encode([
            'email' => $user->email, 'secret' => $secret, 'expires' => $user->temporary_until->format('d/m/Y H:i'),
        ], JSON_THROW_ON_ERROR)));
    }

    public function credentials(Request $request)
    {
        $payload = $request->session()->pull('issued');
        if (! $payload) {
            return redirect()->route('admin.users');
        }

        return response()->view('admin.credentials', json_decode(Crypt::decryptString($payload), true, 512, JSON_THROW_ON_ERROR))
            ->header('Cache-Control', 'no-store, private');
    }
}

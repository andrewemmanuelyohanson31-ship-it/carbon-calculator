<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email or password is incorrect.']);
        }

        $request->session()->regenerate();
        $this->claimAnonymous($request, $request->user());

        return redirect()->intended(route('history'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        $this->claimAnonymous($request, $user);

        return redirect()->route('history');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    // Results made before logging in (same browser) move into the account.
    private function claimAnonymous(Request $request, User $user): void
    {
        $visitorId = $request->cookie('visitor_id');

        if (is_string($visitorId) && Str::isUuid($visitorId)) {
            Calculation::whereNull('user_id')->where('visitor_id', $visitorId)->update(['user_id' => $user->id]);
        }
    }
}

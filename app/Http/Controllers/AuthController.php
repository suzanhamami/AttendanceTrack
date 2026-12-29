<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectAfterLogin($request);
        }

        if (!app()->environment('testing')) {
            $request->session()->forget(['hw1_role', 'hw1_username']);
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials + ['status' => 'active'])) {
            $request->session()->regenerate();
            $request->session()->forget(['hw1_role', 'hw1_username']);

            $user = $request->user();
            $request->session()->put([
                'user_id' => $user->getKey(),
                'department_id' => $user->department_id,
                'user_role' => strtolower($user->role?->role_name ?? 'user'),
            ]);

            return $this->redirectAfterLogin($request);
        }

        return back()->withErrors([
            'username' => 'Invalid username/password or inactive account.',
        ])->onlyInput('username');
    }

    private function redirectAfterLogin(Request $request)
    {
        if (strtolower($request->user()->role?->role_name ?? '') === 'student' && Route::has('student.lectures.index')) {
            return redirect()->route('student.lectures.index');
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

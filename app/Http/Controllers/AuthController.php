<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            // return redirect()->route('courses.index');
            return redirect()->route('students.index');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'The username field is required.', //custom error messages
            'password.required' => 'The password field is required.',
        ]);

        if (Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'status' => 'active' //if account is active, blocks inactive accounts
        ])) {
            $request->session()->regenerate();
            // return redirect()->intended(route('courses.index'));
            return redirect()->intended(route('students.index'));
        }

        return back()->withErrors([
            'username' => 'Invalid credentials or inactive account status.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
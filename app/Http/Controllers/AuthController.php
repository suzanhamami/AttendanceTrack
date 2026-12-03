<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('courses.index');
        }
        return view('auth.login');
    }

    public function login(Request $request)
{
    $credentials = $request->validate([
        'username' => 'required|string',
        'password' => 'required|string',
    ]);

    if (Auth::attempt([
        'username' => $credentials['username'],
        'password' => $credentials['password'],
        'status'   => 'active',
    ])) {
        // Regenerate session ID to prevent Session Fixation
        $request->session()->regenerate();

        // Store additional user data in the session
        session(['user_role' => Auth::user()->role->role_name ?? null]);

        return redirect()->intended(route('courses.index'));
    }

    return back()->withErrors([
        'username' => 'Invalid credentials or inactive account.',
    ]);
}
    public function logout(Request $request)
{
    Auth::logout();

    // Clear all session data and regenerate the session ID and CSRF token
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login')->with('success', 'Logged out successfully.');
}
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Login / logout (shared code, updated for the "Sessions & Validation" homework, chapter 6).
 * Sessions are stored in the database (`sessions` table, SESSION_DRIVER=database).
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('exams.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'The username field is required.',
            'password.required' => 'The password field is required.',
        ]);

        if (Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'status'   => 'active',
        ])) {
            // Regenerate the session ID to prevent Session Fixation.
            $request->session()->regenerate();

            // Store additional user data in the session (read back later with session('user_role') ...).
            session([
                'user_id'   => Auth::id(),
                'user_role' => Auth::user()->role->role_name ?? 'User',
            ]);

            return redirect()->intended(route('exams.dashboard'));
        }

        return back()->withErrors([
            'username' => 'Invalid credentials or inactive account.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // Delete all session data, then create a new session ID and a new CSRF token.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Flash data: shown once on the login page after the redirect.
        return redirect()->route('login')->with('success', 'Logged out successfully.');
    }
}

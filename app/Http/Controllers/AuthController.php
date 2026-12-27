<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectUserHome(Auth::user());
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
            $request->session()->regenerate();
             /** @var \App\Models\User $user */
        $user = Auth::user();

            session([
                'user_id'       => $user->user_id,
                'user_role'     => $user->roleName(),
                'department_id' => $user->department_id,
            ]);

            return $this->redirectUserHome($user);
        }

        return back()->withErrors([
            'username' => 'Invalid credentials or inactive account.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Logged out successfully.');
    }

    private function redirectUserHome($user)
    {
        if ($user->isAdmin() && Route::has('users.index')) {
            return redirect()->route('users.index');
        }

        if ($user->isStudent()) {
            if (Route::has('sections.index')) return redirect()->route('sections.index');
            return redirect()->route('courses.index');
        }

        $blockRoutes = [
            1 => 'users.index',
            2 => 'courses.index',
            3 => 'students.index',
            4 => 'lectures.index',
            5 => 'exams.index',
        ];

        $targetRoute = $blockRoutes[(int) $user->department_id] ?? 'courses.index';

        return Route::has($targetRoute)
            ? redirect()->route($targetRoute)
            : redirect()->route('courses.index');
    }
}
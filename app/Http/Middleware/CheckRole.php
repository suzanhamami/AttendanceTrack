<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;


class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // Homework 1: Temporary session-based login
        $userRole = $request->session()->get('hw1_role');

        // Homework 2: Database-based login
        if (Auth::check()) {
            $user = Auth::user();

            $userRole = null;

            if (method_exists($user, 'role') && $user->role) {
                $userRole = strtolower($user->role->role_name);
            }

            if (!$userRole && $user->role_id == 1) {
                $userRole = 'manager';
            } elseif (!$userRole && $user->role_id == 2) {
                $userRole = 'employee';
            }
        }

        // User must be logged in
        if (!$userRole) {
            return redirect()->route('login');
        }

        // Check if the user has permission
        $allowedRoles = array_map('strtolower', $roles);

        if (!in_array(strtolower($userRole), $allowedRoles, true)) {
            abort(403, 'You do not have permission.');
        }

        return $next($request);
    }
}

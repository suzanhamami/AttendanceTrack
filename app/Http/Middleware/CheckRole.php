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
        if (!Auth::check() || !$request->session()->has('user_id')) {
            return redirect()->route('login')->withErrors(['username' => 'Please login first.']);
        }
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $userRole = $user->roleName();

        // System Administrator bypasses role restrictions across all blocks
        if ($userRole === 'admin') {
            return $next($request);
        }

        $allowedRoles = array_map('strtolower', $roles);

        if (!in_array($userRole, $allowedRoles)) {
            abort(403, 'Unauthorized access: You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBlock
{
    public function handle(Request $request, Closure $next, int $blockId): Response
    {
        if (!Auth::check() || !$request->session()->has('user_id')) {
            return redirect()->route('login')->withErrors(['username' => 'Please login first.']);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Admin can access every block; students are gated by route role middleware (read-only)
        if ($user->isAdmin() || $user->isStudent()) {
            return $next($request);
        }

        if ((int) $user->department_id !== $blockId) {
            abort(403, 'Unauthorized access: You can only access your assigned department block.');
        }

        return $next($request);
    }
}
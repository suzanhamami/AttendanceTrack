<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifySession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $session = $request->session();

        if (
            !$session->has('user_id') ||
            !$session->exists('department_id') ||
            !$session->has('user_role') ||
            (string) $session->get('user_id') !== (string) Auth::id()
        ) {
            Auth::logout();

            $session->invalidate();

            $session->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}


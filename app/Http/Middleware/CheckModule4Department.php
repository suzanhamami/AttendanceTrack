<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModule4Department
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $role = strtolower($user->role?->role_name ?? '');
        $department = $request->session()->get('department_id');

        abort_unless($user->status === 'active', 403, 'This account is inactive.');

        abort_unless(
            $role === $request->session()->get('user_role')
                && (string) $department === (string) $user->department_id,
            403,
            'Your department or role has changed. Sign out and sign in again.'
        );

        $blockMiddleware = app('router')->getMiddleware()['block'] ?? null;
        if ($blockMiddleware) {
            return app($blockMiddleware)->handle($request, $next, 4);
        }

        abort_unless($role === 'admin' || (int) $department === 4, 403, 'You can only access your assigned department block.');

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RequireModule4Student
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->status === 'active', 403, 'This account is inactive.');
        abort_unless(Schema::hasTable('attendance_student_accounts'), 403, 'Student access is unavailable.');

        $studentId = DB::table('attendance_student_accounts as accounts')
            ->join('students', 'students.student_id', '=', 'accounts.student_id')
            ->where('accounts.user_id', $request->user()->getKey())
            ->value('accounts.student_id');

        abort_if($studentId === null, 403, 'This account has no linked student record.');

        $request->attributes->set('module4_student_id', (int) $studentId);

        return $next($request);
    }
}

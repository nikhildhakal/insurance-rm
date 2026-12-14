<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read access to employee profile data: "view employees" sees anyone;
 * "view own employee profile" sees only the signed-in user's own record
 * (employees.id == users.id). Routes without an {employee} segment (lookups,
 * options) are open to both.
 */
class ViewEmployeeOrSelf
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        if ($user->can('view employees')) {
            return $next($request);
        }

        $employee = $request->route('employee');
        $employeeId = is_object($employee) ? $employee->getKey() : $employee;
        $isOwn = $employeeId === null || (int) $employeeId === (int) $user->id;

        abort_unless($isOwn && $user->can('view own employee profile'), 403);

        return $next($request);
    }
}

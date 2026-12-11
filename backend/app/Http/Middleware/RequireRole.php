<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->attributes->get('piket_user');
        abort_if($user === null, 401, 'Sesi tidak aktif. Silakan masuk.');
        abort_unless(in_array($user['role'], $roles, true), 403, 'Anda tidak memiliki hak akses.');

        return $next($request);
    }
}

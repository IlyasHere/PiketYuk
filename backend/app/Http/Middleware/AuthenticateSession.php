<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSession
{
    public function __construct(private readonly AuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->auth->currentUser($request->session());
        abort_if($user === null, 401, 'Sesi tidak aktif. Silakan masuk.');

        $request->attributes->set('piket_user', $user);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\ApiTokenAuth;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function __construct(private readonly ApiTokenAuth $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response|JsonResponse
    {
        $user = $this->auth->resolveUser($request);

        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $request->attributes->set('authUser', $user);

        return $next($request);
    }
}

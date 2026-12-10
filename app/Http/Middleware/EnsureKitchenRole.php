<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKitchenRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isActive()) {
            abort(403);
        }

        $role = $user->role instanceof UserRole ? $user->role->value : $user->role;

        if (! in_array($role, [UserRole::Admin->value, UserRole::Kitchen->value], true)) {
            abort(403);
        }

        return $next($request);
    }
}

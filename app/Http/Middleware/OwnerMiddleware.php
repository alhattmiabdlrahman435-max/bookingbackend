<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OwnerMiddleware
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $this->unauthorizedResponse();
        }

        if (!$user->hasRole(UserRole::Admin->value, UserRole::Owner->value)) {
            return $this->forbiddenResponse('هذا الإجراء متاح فقط للمشرفين والمالكين');
        }

        return $next($request);
    }
}

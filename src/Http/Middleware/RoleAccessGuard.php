<?php

namespace Shahnewaz\PermissibleNg\Http\Middleware;

use Closure;

class RoleAccessGuard
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $role)
    {
        $roles = is_array($role)
            ? $role
            : explode('|', $role);

        $user = auth()->user();
        if (!$user) {
            return $this->handleUnauthorized($request, $roles);
        }

        // A route declaring multiple roles requires the user to hold every one of them.
        if (!collect($roles)->every(fn($r) => $user->hasRole($r))) {
            return $this->handleUnauthorized($request, $roles);
        }

        return $next($request);
    }

    private function handleUnauthorized($request, $roles) {
        return $request->expectsJson()
            ? response()->json(['message' => 'Unauthorized. Route: ' . $request->route()->getName() . ' Role(s) required: ' . implode(', ', $roles)], 403)
            : back()->withInput()->withMessage('You are not authorized to access the specified route. Route: ' . $request->route()->getName() . ' Role(s) required: ' . implode(', ', $roles));
    }
}

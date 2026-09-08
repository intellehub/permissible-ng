<?php

namespace Shahnewaz\PermissibleNg\Http\Middleware;

use Closure;

class PermissionAccessGuard
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $permission)
    {
        $permissions = is_array($permission)
            ? $permission
            : explode('|', $permission);

        // More efficient permission checking
        $user = auth()->user();
        if (!$user) {
            return $this->handleUnauthorized($request, $permissions);
        }

        // A route declaring multiple permissions requires the user to hold every one of them.
        if (!collect($permissions)->every(fn($perm) => $user->hasPermission($perm))) {
            return $this->handleUnauthorized($request, $permissions);
        }

        return $next($request);
    }

    private function handleUnauthorized($request, $permissions) {
        return $request->expectsJson()
            ? response()->json(['message' => 'Unauthorized. Route: ' . $request->route()->getName() . ' Permission(s) required: ' . implode(', ', $permissions)], 403)
            : back()->withInput()->withMessage('You are not authorized to access the specified feature. Route: ' . $request->route()->getName() . ' Permission(s) required: ' . implode(', ', $permissions));
    }
}

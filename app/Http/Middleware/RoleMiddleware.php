<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            return redirect()->guest(route('login'));
        }

        $user = $request->user();

        // Check if user has any of the specified roles
        $hasRole = false;
        foreach ($roles as $role) {
            if ($user->role && $user->role->name === $role) {
                $hasRole = true;
                break;
            }
        }

        if (!$hasRole) {
            // User does not have required role
            abort(403, 'Unauthorized action.');
        }

        return $next($request);
    }
}
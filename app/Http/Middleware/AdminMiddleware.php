<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->guest(route('admin.login'));
        }

        $user = auth()->user();

        if (!$user->is_active || !in_array($user->role, ['super_admin', 'admin', 'editor'], true)) {
            auth()->logout();
            return redirect()->route('admin.login')->with('error', 'You do not have admin access.');
        }

        return $next($request);
    }
}

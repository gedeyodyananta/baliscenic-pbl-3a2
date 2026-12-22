<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthUserMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            $message = $request->session()->get('error', __('app.auth_required'));
            if ($request->routeIs('reviews.reports.store') && $request->expectsJson()) {
                return response()->json(['message' => $message], Response::HTTP_UNAUTHORIZED);
            }

            return redirect()->route('login')
                ->with('error', $message);
        }

        abort_unless($user->isCustomer(), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}

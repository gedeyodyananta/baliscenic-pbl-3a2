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
            return redirect()->route('login')
                ->with('error', $request->session()->get('error', __('app.auth_required')));
        }

        abort_unless($user->isCustomer(), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}

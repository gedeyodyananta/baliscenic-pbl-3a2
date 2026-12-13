<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->guest(route('admin.login'))
                ->with('error', $request->session()->get('error', __('app.auth_required')));
        }

        abort_unless(auth()->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}

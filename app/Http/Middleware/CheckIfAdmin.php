<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckIfAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = backpack_user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->guest(backpack_url('login'));
        }

        if (! (bool) $user->is_active) {
            backpack_auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403, 'Akoonkaagu ma shaqaynayo.');
        }

        $role = strtolower(trim((string) $user->role));

        if (! in_array($role, ['admin', 'super-admin'], true)) {
            abort(403, 'Ma lihid oggolaanshaha maamulka.');
        }

        return $next($request);
    }
}

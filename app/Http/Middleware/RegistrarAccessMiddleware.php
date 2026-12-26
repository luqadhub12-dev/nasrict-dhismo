<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RegistrarAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || strtolower((string) ($user->role ?? '')) !== 'registrar') {
            return $next($request);
        }

        $method = strtoupper($request->method());
        $path = trim($request->path(), '/');

        // Logout remains available outside working hours.
        if ($method === 'POST' && $path === 'api/auth/logout') {
            return $next($request);
        }

        if (! $this->withinWorkingHours()) {
            return response()->json([
                'message' => 'Adeegga registrar-ku wuxuu shaqeeyaa Sabti ilaa Khamiis, 08:00 ilaa 15:00 waqtiga Muqdisho.'
            ], 403);
        }

        $allowed =
            ($method === 'GET' && $path === 'api/auth/me')
            || ($method === 'POST' && $path === 'api/registrations/sync')
            || ($method === 'GET' && $path === 'api/gis/footprints/match')
            || ($method === 'POST' && preg_match('#^api/gis/footprints/[0-9]+/confirm$#', $path) === 1);

        if (! $allowed) {
            return response()->json([
                'message' => 'Akoonka registrar-ka looma oggola qaybtaan.'
            ], 403);
        }

        return $next($request);
    }

    private function withinWorkingHours(): bool
    {
        $now = now('Africa/Mogadishu');

        return $now->dayOfWeek !== 5
            && $now->format('H:i') >= '08:00'
            && $now->format('H:i') < '15:00';
    }
}

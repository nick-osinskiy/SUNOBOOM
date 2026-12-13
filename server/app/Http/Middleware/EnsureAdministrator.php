<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin === true, 403, '', [
            'Cache-Control' => 'private, no-store',
            'Vary' => 'Cookie',
        ]);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->setVary('Cookie', false);

        return $response;
    }
}

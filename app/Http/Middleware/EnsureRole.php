<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $rol): Response
    {
        abort_unless($request->user()?->estado === 'activo' && $request->user()?->rol === $rol, 403);
        return $next($request);
    }
}

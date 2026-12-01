<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe uma rota a um ou mais perfis de usuário.
 * Uso: Route::middleware('perfil:administrador')
 */
class VerificaPerfil
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! in_array($usuario->perfil, $perfis, true)) {
            abort(403, 'Acesso restrito: seu perfil não tem permissão para esta área.');
        }

        return $next($request);
    }
}

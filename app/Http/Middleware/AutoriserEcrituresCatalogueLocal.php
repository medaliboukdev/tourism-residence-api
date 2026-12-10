<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AutoriserEcrituresCatalogueLocal
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app()->environment('local', 'testing'), 403, 'Les écritures du catalogue sont réservées à l’environnement local.');

        return $next($request);
    }
}

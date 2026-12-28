<?php

namespace App\Http\Middleware;

use App\Support\PublicVisibility;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Routes publiques : les publications dont is_visible est à faux n'y apparaissent nulle part (voir PublicVisibility) */
class HideInvisiblePublications
{
    public function handle(Request $request, Closure $next): Response
    {
        PublicVisibility::enable();

        return $next($request);
    }
}

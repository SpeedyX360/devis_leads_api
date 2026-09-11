<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laisse passer une requête seulement si son token est celui d'un de nos sites.
 *
 * Le site reconnu est déposé dans `$request->attributes`, sous « site ».
 *
 * L'interface fait passer ce middleware avant la limitation de débit, qui a
 * besoin de connaître le site pour compter ses requêtes à part.
 */
class AuthentifierSite implements AuthenticatesRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $site = $token ? Site::parToken($token) : null;

        if ($site === null) {
            return response()->json(['erreur' => 'Token absent ou inconnu.'], 401);
        }

        $request->attributes->set('site', $site);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

class EmpecherCacheNavigateur
{
    public function handle(Request $request, Closure $next): Response
    {
        $connecte = $request->user() !== null;
        $response = $next($request);

        if ($connecte || $request->user() !== null || $request->headers->has(Header::INERTIA)) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}

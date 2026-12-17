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
        $connecte = $request->user() !== null || $request->hasCookie(config('site.candidat.cookie'));
        $response = $next($request);

        if ($connecte || $request->user() !== null || $request->headers->has(Header::INERTIA) || $this->pagePrivee($request)) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    protected function pagePrivee(Request $request): bool
    {
        return (bool) preg_match('/^[a-z]{2}\.candidat\./', (string) $request->route()?->getName());
    }
}

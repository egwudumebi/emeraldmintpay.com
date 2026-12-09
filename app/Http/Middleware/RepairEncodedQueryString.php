<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RepairEncodedQueryString
{
    /**
     * Redirect links whose "&" separators were HTML-escaped to "&amp;" (for example when copied
     * from an email's raw source) to the intended URL, so signed links still validate.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $queryString = (string) $request->server->get('QUERY_STRING');

        if (str_contains($queryString, '&amp;') && $request->isMethod('GET')) {
            return redirect()->to($request->url().'?'.str_replace('&amp;', '&', $queryString));
        }

        return $next($request);
    }
}

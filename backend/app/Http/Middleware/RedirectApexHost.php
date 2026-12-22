<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectApexHost
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        if ($host === 'balajiroyalevents.com') {
            $target = 'https://www.balajiroyalevents.com'.$request->getRequestUri();

            return redirect()->away($target, 301);
        }

        return $next($request);
    }
}

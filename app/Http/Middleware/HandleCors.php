<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HandleCors
{
    public function handle(Request $request, Closure $next)
    {
        // Handle preflight OPTIONS request
        if ($request->isMethod('OPTIONS')) {
            $headers = [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Authorization, Accept, Origin, X-Requested-With, X-Requested-By',
                'Access-Control-Max-Age' => '86400',
            ];

            // Echo back the requested headers if present
            if ($request->hasHeader('Access-Control-Request-Headers')) {
                $headers['Access-Control-Allow-Headers'] = $request->header('Access-Control-Request-Headers') . ', Content-Type, Authorization';
            }

            return response('', 200)->withHeaders($headers);
        }

        $response = $next($request);

        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept, Origin, X-Requested-With, X-Requested-By');

        return $response;
    }
}

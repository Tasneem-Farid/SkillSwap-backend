<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CustomCors
{
    public function handle(Request $request, Closure $next): Response
    {
        Log::info('CUSTOM CORS MIDDLEWARE REACHED', [
            'method' => $request->method(),
            'path' => $request->path(),
            'origin' => $request->header('Origin'),
        ]);

        $origin = $request->header('Origin');

        $allowedOrigins = [
            'http://localhost:5173',
            'https://skillswap-frontend-ob4m.onrender.com',
        ];

        if ($request->isMethod('OPTIONS')) {
            $response = response('', 204);
        } else {
            $response = $next($request);
        }

        $response->headers->set('X-Custom-Cors', 'Middleware-Reached');

        if ($origin && in_array($origin, $allowedOrigins, true)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Vary', 'Origin');
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin');
        }

        return $response;
    }
}

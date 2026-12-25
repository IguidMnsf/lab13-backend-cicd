<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = config('services.lab11_api_key');
        if (!is_string($key) || trim($key) === '') {
            return response()->json(['error' => 'API_KEY non configuree'], 503);
        }
        $provided = $request->bearerToken();
        if (!is_string($provided) || !hash_equals($key, $provided)) {
            return response()->json(['error' => 'Cle API invalide ou absente'], 401);
        }
        return $next($request);
    }
}

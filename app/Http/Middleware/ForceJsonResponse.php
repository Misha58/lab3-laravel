<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Для всех запросов к /api/... просим Laravel отвечать JSON-ом
// (ошибки проверки, 401, 403, 404 тоже придут в JSON, а не HTML-страницей)
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        $response = $next($request);

        // русские буквы в ответе пишем как есть, а не Г...
        if ($response instanceof JsonResponse) {
            $response->setEncodingOptions($response->getEncodingOptions() | JSON_UNESCAPED_UNICODE);
        }

        return $response;
    }
}

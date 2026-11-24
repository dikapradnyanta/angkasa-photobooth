<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AddLogContext
{
    /**
     * Tempel correlation id, session_id, dan order_id ke semua log dalam request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientSession = $request->attributes->get('client_session');

        $context = [
            'correlation_id' => $request->header('X-Correlation-Id') ?: (string) Str::uuid(),
            'session_id' => $clientSession?->_id
                ?? $request->input('session_id')
                ?? $request->route('id')
                ?? $request->route('sessionId'),
            'order_id' => $request->input('order_id') ?? $request->route('order_id'),
        ];

        Log::shareContext(array_filter($context, fn ($value) => $value !== null && $value !== ''));

        try {
            return $next($request);
        } finally {
            Log::withoutContext(array_keys($context));
            Log::flushSharedContext();
        }
    }
}

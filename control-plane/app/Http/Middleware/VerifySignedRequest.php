<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Zunnesco\Domains\Schema\Hmac;

class VerifySignedRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('domains.api_key');
        if ($secret === '') {
            return response()->json([
                'ok' => false,
                'code' => 'API_NOT_CONFIGURED',
                'message' => 'Set ZNDO_API_KEY. The control plane is not a public open API.',
            ], 501);
        }

        $timestamp = (string) $request->header('X-Zndo-Timestamp', '');
        $signature = (string) $request->header('X-Zndo-Signature', '');
        $path = '/'.$request->path();
        $body = $request->getContent();

        if (! Hmac::verify($secret, $timestamp, $request->method(), $path, $body, $signature, time(), (int) config('domains.hmac_skew'))) {
            return response()->json([
                'ok' => false,
                'code' => 'INVALID_SIGNATURE',
                'message' => 'Signed HMAC timestamp + key is required.',
            ], 401);
        }

        return $next($request);
    }
}

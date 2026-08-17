<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Zunnesco\Domains\Schema\Hmac;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'domains.api_key' => 'test-zndo-key',
            'domains.hmac_skew' => 300,
        ]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, string>
     */
    protected function signedHeaders(string $method, string $path, array $body = [], string $idem = ''): array
    {
        $raw = $body ? json_encode($body) : '';
        $timestamp = (string) time();
        $headers = [
            'X-Zndo-Timestamp' => $timestamp,
            'X-Zndo-Key' => 'test',
            'X-Zndo-Signature' => Hmac::sign('test-zndo-key', $timestamp, $method, $path, (string) $raw),
            'Accept' => 'application/json',
        ];
        if ($idem !== '') {
            $headers['Idempotency-Key'] = $idem;
        }

        return $headers;
    }
}

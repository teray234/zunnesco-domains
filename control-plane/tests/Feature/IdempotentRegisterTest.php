<?php

namespace Tests\Feature;

use App\Models\Domain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotentRegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsigned_requests_are_rejected(): void
    {
        $this->postJson('/api/v1/domains/register', [
            'fqdn' => 'unsigned.com',
        ])->assertStatus(401)->assertJsonPath('code', 'INVALID_SIGNATURE');
    }

    public function test_register_is_idempotent(): void
    {
        $body = ['fqdn' => 'idempotent-core.com', 'auto_renew' => true];
        $headers = $this->signedHeaders('POST', '/api/v1/domains/register', $body, 'idem-1');

        $first = $this->postJson('/api/v1/domains/register', $body, $headers);
        $first->assertCreated()->assertJsonPath('ok', true)->assertJsonPath('owned', true);

        $second = $this->postJson('/api/v1/domains/register', $body, $headers);
        $second->assertCreated()->assertJsonPath('external_id', $first->json('external_id'));

        $this->assertSame(1, Domain::query()->where('fqdn', 'idempotent-core.com')->count());
    }

    public function test_unsupported_tld_is_not_available(): void
    {
        $headers = $this->signedHeaders('GET', '/api/v1/domains/search');
        $res = $this->getJson('/api/v1/domains/search?q=hello.xyz', $headers);
        $res->assertOk()->assertJsonPath('results.0.status', 'unsupported');
    }
}

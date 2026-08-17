<?php

namespace App\Domains;

use App\Models\Domain;
use App\Models\DomainConnection;
use App\Models\DomainDnsRecord;
use App\Models\DomainDnsVersion;
use App\Models\DomainRegistration;
use App\Registrars\RegistrarManager;
use App\Search\SearchService;
use Illuminate\Support\Facades\DB;
use Zunnesco\Domains\DnsProvider\ZoneEditor;
use Zunnesco\Domains\Schema\DomainName;

class DomainService
{
    public function __construct(
        private RegistrarManager $registrars,
        private SearchService $search,
    ) {
    }

    public function search(mixed $query): array
    {
        return $this->search->search($query);
    }

    public function register(array $request, string $idempotencyKey): array
    {
        if ($idempotencyKey === '') {
            return ['ok' => false, 'code' => 'IDEMPOTENCY_REQUIRED', 'owned' => false];
        }

        $existing = DomainRegistration::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing->result_json ?? ['ok' => true, 'replay' => true, 'id' => $existing->domain_id];
        }

        $adapter = $this->registrars->default();
        $result = $adapter->register(array_merge($request, ['idempotency_key' => $idempotencyKey]));

        if (empty($result['ok'])) {
            DomainRegistration::query()->create([
                'idempotency_key' => $idempotencyKey,
                'fqdn' => $request['fqdn'] ?? '',
                'status' => 'failed',
                'result_json' => $result,
            ]);

            return $result;
        }

        return DB::transaction(function () use ($result, $idempotencyKey, $request) {
            $fqdn = DomainName::normalize($result['fqdn'] ?? ($request['fqdn'] ?? ''));
            $domain = Domain::query()->create([
                'fqdn' => $fqdn,
                'tld' => DomainName::tld($fqdn),
                'status' => 'registered',
                'registrar_id' => null,
                'dns_provider_id' => null,
                'external_id' => $result['external_id'] ?? '',
                'locked' => true,
                'auto_renew' => ! empty($request['auto_renew']),
                'expires_at' => isset($result['registrar_expires_at']) ? $result['registrar_expires_at'] : null,
                'created_at_evidence' => $result['registrar_created_at'] ?? null,
                'expires_at_evidence' => $result['registrar_expires_at'] ?? null,
                'grace_until' => $result['grace_until'] ?? null,
                'redemption_until' => $result['redemption_until'] ?? null,
                'price_snapshot' => $result['price_snapshot'] ?? null,
                'sandbox' => true,
            ]);

            $payload = array_merge($result, ['id' => $domain->id]);
            DomainRegistration::query()->create([
                'domain_id' => $domain->id,
                'idempotency_key' => $idempotencyKey,
                'fqdn' => $fqdn,
                'status' => 'registered',
                'result_json' => $payload,
            ]);

            return $payload;
        });
    }

    public function renew(Domain $domain, array $request, string $idempotencyKey): array
    {
        if ($idempotencyKey === '') {
            return ['ok' => false, 'code' => 'IDEMPOTENCY_REQUIRED'];
        }

        $result = $this->registrars->default()->renew(array_merge($request, [
            'external_id' => $domain->external_id,
            'idempotency_key' => $idempotencyKey,
        ]));

        if (! empty($result['ok'])) {
            $domain->expires_at = $result['registrar_expires_at'] ?? $domain->expires_at;
            $domain->expires_at_evidence = $result['registrar_expires_at'] ?? $domain->expires_at_evidence;
            $domain->grace_until = $result['grace_until'] ?? null;
            $domain->redemption_until = $result['redemption_until'] ?? null;
            $domain->save();
        }

        return $result;
    }

    public function transfer(Domain $domain, array $request, string $idempotencyKey): array
    {
        return $this->registrars->default()->transfer(array_merge($request, [
            'fqdn' => $domain->fqdn,
            'idempotency_key' => $idempotencyKey,
        ]));
    }

    public function lock(Domain $domain, bool $locked): array
    {
        $domain->locked = $locked;
        $domain->save();

        return ['ok' => true, 'id' => $domain->id, 'locked' => $domain->locked];
    }

    public function dns(Domain $domain): array
    {
        $records = DomainDnsRecord::query()->where('domain_id', $domain->id)->get()->toArray();

        return ['ok' => true, 'records' => $records, 'warning' => ZoneEditor::dnssec_warning()];
    }

    public function publishDns(Domain $domain, array $records): array
    {
        $current = DomainDnsRecord::query()->where('domain_id', $domain->id)->get()->map(fn ($row) => [
            'type' => $row->type,
            'name' => $row->name,
            'value' => $row->value,
            'ttl' => $row->ttl,
            'priority' => $row->priority,
        ])->all();

        $preview = ZoneEditor::diff($current, $records);
        if ($preview['conflicts']) {
            return ['ok' => false, 'code' => 'CONFLICTS', 'preview' => $preview];
        }

        $version = (int) DomainDnsVersion::query()->where('domain_id', $domain->id)->max('version');
        DomainDnsVersion::query()->create([
            'domain_id' => $domain->id,
            'version' => $version + 1,
            'records_json' => $current,
            'note' => 'pre-publish',
        ]);

        DomainDnsRecord::query()->where('domain_id', $domain->id)->delete();
        foreach ($records as $record) {
            $check = ZoneEditor::validate_record($record);
            if (empty($check['ok'])) {
                return ['ok' => false, 'code' => 'INVALID_RECORDS', 'errors' => $check['errors'], 'preview' => $preview];
            }
            DomainDnsRecord::query()->create(array_merge($check['record'], ['domain_id' => $domain->id]));
        }

        return ['ok' => true, 'preview' => $preview, 'records' => $this->dns($domain)['records']];
    }

    public function connect(Domain $domain, array $args): array
    {
        $connection = DomainConnection::query()->create([
            'domain_id' => $domain->id,
            'target_type' => $args['target_type'] ?? '',
            'target_id' => (string) ($args['target_id'] ?? ''),
            'status' => 'pending',
            'records_json' => $args['records'] ?? [],
        ]);

        return ['ok' => true, 'connection' => $connection];
    }

    public function health(Domain $domain): array
    {
        $exp = 0;
        if ($domain->expires_at_evidence) {
            $days = (strtotime((string) $domain->expires_at_evidence) - time()) / 86400;
            $exp = (int) max(0, min(100, $days));
        }

        return [
            'expiration' => $exp,
            'lock' => $domain->locked ? 100 : 20,
            'dns' => DomainDnsRecord::query()->where('domain_id', $domain->id)->exists() ? 80 : 40,
            'ssl' => 40,
            'note' => 'Health dimensions are separate. Hosting owns certificate install. Prefer RDAP over WHOIS; monitoring is stubbed in Core.',
        ];
    }
}

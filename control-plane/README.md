# Zunnesco Domains control plane

Laravel 13 app (PHP 8.3+) that is the authoritative domain control plane. WordPress and (future) Zunnesco Hosting consume it through signed APIs.

Default registrar is the **sandbox/generic** adapter. Live Cloudflare / Namecheap / NameSilo / OpenSRS adapters are honest stubs: capabilities are never assumed, and they never return fake success.

## Setup

```bash
cd control-plane
cp .env.example .env
composer install
php artisan key:generate
# set ZNDO_API_KEY in .env
php artisan migrate
php artisan db:seed
php artisan serve
```

SQLite works out of the box. Seeded `.com` `.io` `.app` `.net` prices are **samples until synced** from a live registrar.

## Auth

All `/api/v1/*` routes require HMAC headers:

- `X-Zndo-Timestamp` — unix seconds
- `X-Zndo-Signature` — `hmac_sha256(timestamp + "\n" + METHOD + "\n" + path + "\n" + sha256(body), ZNDO_API_KEY)`
- `Idempotency-Key` — required on register / transfer / renew

## HTTP API

```
GET  /api/v1/domains/search
POST /api/v1/domains/register
POST /api/v1/domains/{id}/renew
POST /api/v1/domains/{id}/transfer
POST /api/v1/domains/{id}/lock
GET  /api/v1/domains/{id}/dns
PUT  /api/v1/domains/{id}/dns
POST /api/v1/domains/{id}/connections
GET  /api/v1/domains/{id}/health
```

## Tests

Without Composer (package schema):

```bash
php tests/DomainSchemaTest.php
```

With phpunit after `composer install`:

```bash
php artisan test
```

The Feature suite covers unsigned rejection, idempotent register, and unsupported TLD (never fake available).

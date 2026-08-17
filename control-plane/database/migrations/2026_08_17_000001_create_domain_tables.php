<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_registrars', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 64)->unique();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->boolean('sandbox')->default(true);
            $table->timestamps();
        });

        Schema::create('domain_registrar_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registrar_id')->constrained('domain_registrars')->cascadeOnDelete();
            $table->string('vault_ref')->nullable();
            $table->text('encrypted_blob')->nullable();
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_tlds', function (Blueprint $table) {
            $table->id();
            $table->string('tld', 64)->unique();
            $table->boolean('sample_until_sync')->default(true);
            $table->timestamps();
        });

        Schema::create('domain_tld_capabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tld_id')->constrained('domain_tlds')->cascadeOnDelete();
            $table->foreignId('registrar_id')->nullable()->constrained('domain_registrars')->nullOnDelete();
            $table->string('flag', 64);
            $table->boolean('supported')->default(false);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
            $table->unique(['tld_id', 'registrar_id', 'flag']);
        });

        Schema::create('domain_tld_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tld_id')->constrained('domain_tlds')->cascadeOnDelete();
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('create_minor')->default(0);
            $table->unsignedInteger('renew_minor')->default(0);
            $table->unsignedInteger('transfer_minor')->default(0);
            $table->boolean('premium_renewal')->default(false);
            $table->boolean('sample_until_sync')->default(true);
            $table->timestamps();
        });

        Schema::create('domain_dns_providers', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 64)->unique();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('fqdn')->unique();
            $table->string('tld', 64);
            $table->string('status', 32)->default('pending')->index();
            $table->foreignId('registrar_id')->nullable()->constrained('domain_registrars')->nullOnDelete();
            $table->foreignId('dns_provider_id')->nullable()->constrained('domain_dns_providers')->nullOnDelete();
            $table->string('external_id')->nullable()->index();
            $table->unsignedBigInteger('client_user_id')->default(0);
            $table->boolean('locked')->default(true);
            $table->boolean('auto_renew')->default(true);
            $table->string('ssl_status', 32)->default('pending');
            $table->json('ssl_dns_challenge')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at_evidence')->nullable();
            $table->timestamp('expires_at_evidence')->nullable();
            $table->timestamp('grace_until')->nullable();
            $table->timestamp('redemption_until')->nullable();
            $table->json('price_snapshot')->nullable();
            $table->boolean('sandbox')->default(true);
            $table->timestamps();
        });

        Schema::create('domain_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('role', 32);
            $table->string('name');
            $table->string('org')->nullable();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('address1')->nullable();
            $table->string('city')->nullable();
            $table->string('region')->nullable();
            $table->string('postal')->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamps();
        });

        Schema::create('domain_contact_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('domain_contacts')->cascadeOnDelete();
            $table->string('role', 32);
            $table->timestamps();
            $table->unique(['domain_id', 'role']);
        });

        Schema::create('domain_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();
            $table->string('idempotency_key')->unique();
            $table->string('fqdn');
            $table->string('status', 32);
            $table->json('result_json')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();
            $table->string('fqdn');
            $table->string('direction', 16);
            $table->string('status', 32)->default('pending');
            $table->string('idempotency_key')->nullable()->unique();
            $table->string('auth_code_vault')->nullable();
            $table->text('auth_code_enc')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->string('idempotency_key')->unique();
            $table->string('status', 32);
            $table->timestamp('expires_at_evidence')->nullable();
            $table->json('price_snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->string('status', 32);
            $table->string('source', 64)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_dns_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->foreignId('dns_provider_id')->nullable()->constrained('domain_dns_providers')->nullOnDelete();
            $table->string('zone');
            $table->timestamps();
        });

        Schema::create('domain_dns_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('name');
            $table->text('value');
            $table->unsignedInteger('ttl')->default(3600);
            $table->unsignedInteger('priority')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_dns_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('records_json')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['domain_id', 'version']);
        });

        Schema::create('domain_nameserver_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('nameservers');
            $table->timestamps();
        });

        Schema::create('domain_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->string('target_type');
            $table->string('target_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->json('records_json')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('status', 32)->default('pending');
            $table->json('challenge')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_health_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->unsignedTinyInteger('expiration')->default(0);
            $table->unsignedTinyInteger('lock')->default(0);
            $table->unsignedTinyInteger('dns')->default(0);
            $table->unsignedTinyInteger('ssl')->default(0);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();
            $table->string('channel', 32);
            $table->string('template');
            $table->timestamp('sent_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('domain_reseller_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tld_id')->constrained('domain_tlds')->cascadeOnDelete();
            $table->unsignedBigInteger('reseller_id')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('retail_create_minor')->default(0);
            $table->unsignedInteger('retail_renew_minor')->default(0);
            $table->boolean('negative_margin_approved')->default(false);
            $table->timestamps();
        });

        Schema::create('domain_audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();
            $table->string('event', 64);
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $tables = [
            'domain_audit_log',
            'domain_reseller_prices',
            'domain_notifications',
            'domain_health_checks',
            'domain_verification_requests',
            'domain_connections',
            'domain_nameserver_groups',
            'domain_dns_versions',
            'domain_dns_records',
            'domain_dns_zones',
            'domain_status_history',
            'domain_renewals',
            'domain_transfers',
            'domain_registrations',
            'domain_contact_assignments',
            'domain_contacts',
            'domains',
            'domain_dns_providers',
            'domain_tld_prices',
            'domain_tld_capabilities',
            'domain_tlds',
            'domain_registrar_credentials',
            'domain_registrars',
        ];
        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};

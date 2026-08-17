<?php

namespace Database\Seeders;

use App\Models\DomainTld;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Registrar\Capability;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandboxId = DB::table('domain_registrars')->insertGetId([
            'driver' => 'sandbox',
            'name' => 'Sandbox / Generic',
            'active' => true,
            'sandbox' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('domain_dns_providers')->insert([
            ['driver' => 'local', 'name' => 'Local zone editor', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['driver' => 'cloudflare_dns', 'name' => 'Cloudflare DNS (stub)', 'active' => false, 'created_at' => now(), 'updated_at' => now()],
            ['driver' => 'route53', 'name' => 'Route 53 (stub)', 'active' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        foreach (SandboxAdapter::sample_tlds() as $tld => $row) {
            $tldId = DomainTld::query()->create([
                'tld' => $tld,
                'sample_until_sync' => true,
            ])->id;

            foreach ($row['flags'] as $flag) {
                DB::table('domain_tld_capabilities')->insert([
                    'tld_id' => $tldId,
                    'registrar_id' => $sandboxId,
                    'flag' => $flag,
                    'supported' => true,
                    'checked_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('domain_tld_prices')->insert([
                'tld_id' => $tldId,
                'currency' => $row['prices']['currency'],
                'create_minor' => $row['prices']['create_minor'],
                'renew_minor' => $row['prices']['renew_minor'],
                'transfer_minor' => $row['prices']['transfer_minor'],
                'premium_renewal' => false,
                'sample_until_sync' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        unset($sandboxId);
        Capability::normalize_tld('com');
    }
}

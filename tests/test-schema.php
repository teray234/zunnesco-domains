<?php
/**
 * Schema tests. Run: php tests/test-schema.php
 *
 * @package Zunnesco\Domains
 */

if ( php_sapi_name() !== 'cli' ) {
	exit;
}

$root = dirname( __DIR__ );

require $root . '/control-plane/packages/registrar-sdk/src/RegistrarAdapter.php';
require $root . '/control-plane/packages/registrar-sdk/src/Capability.php';
require $root . '/control-plane/packages/registrar-sdk/src/Availability.php';
require $root . '/control-plane/packages/domain-schema/src/DomainName.php';
require $root . '/control-plane/packages/domain-schema/src/Scoring.php';
require $root . '/control-plane/packages/domain-schema/src/Secrets.php';
require $root . '/control-plane/packages/domain-schema/src/AiGuard.php';
require $root . '/control-plane/packages/domain-schema/src/Hmac.php';
require $root . '/control-plane/packages/pricing-engine/src/Money.php';
require $root . '/control-plane/packages/pricing-engine/src/PriceSnapshot.php';
require $root . '/control-plane/packages/pricing-engine/src/Checkout.php';
require $root . '/control-plane/packages/dns-provider-sdk/src/ZoneEditor.php';
require $root . '/control-plane/packages/registrar-sdk/src/Adapters/SandboxAdapter.php';
require $root . '/control-plane/packages/registrar-sdk/src/Adapters/StubRegistrarAdapter.php';
require $root . '/control-plane/packages/registrar-sdk/src/Adapters/CloudflareRegistrarAdapter.php';
require $root . '/control-plane/packages/registrar-sdk/src/Adapters/GenericHttpEppAdapter.php';

use Zunnesco\Domains\DnsProvider\ZoneEditor;
use Zunnesco\Domains\Pricing\Checkout;
use Zunnesco\Domains\Pricing\Money;
use Zunnesco\Domains\Pricing\PriceSnapshot;
use Zunnesco\Domains\Registrar\Adapters\CloudflareRegistrarAdapter;
use Zunnesco\Domains\Registrar\Adapters\GenericHttpEppAdapter;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Registrar\Availability;
use Zunnesco\Domains\Schema\AiGuard;
use Zunnesco\Domains\Schema\Scoring;
use Zunnesco\Domains\Schema\Secrets;

$failed = 0;
function zndo_assert( $ok, $label ) {
	global $failed;
	if ( $ok ) {
		echo "ok  $label\n";
		return;
	}
	++$failed;
	fwrite( STDERR, "FAIL $label\n" );
}

$adapter = new SandboxAdapter();

$xyz = $adapter->capabilities( 'xyz' );
zndo_assert( empty( $xyz['supported'] ) && 'unsupported' === $xyz['result'], 'capabilities not assumed for unknown TLD' );

$search_xyz = $adapter->search( 'hello.xyz' );
zndo_assert( isset( $search_xyz['results'][0]['status'] ) && Availability::UNSUPPORTED === $search_xyz['results'][0]['status'], 'unsupported TLD is not fake available' );

$search_ok = $adapter->search( 'brandnew.com' );
zndo_assert( Availability::AVAILABLE === $search_ok['results'][0]['status'] && false === $search_ok['results'][0]['owned'], 'available is not owned until register' );

$cf = new CloudflareRegistrarAdapter();
$cf_cap = $cf->capabilities( 'com' );
zndo_assert( empty( $cf_cap['supported'] ) && 'NOT_CONFIGURED' === $cf_cap['code'], 'cloudflare stub is honest' );

$epp = new GenericHttpEppAdapter();
$epp_reg = $epp->register( array( 'fqdn' => 'x.com' ) );
zndo_assert( empty( $epp_reg['ok'] ) && 'DELAYED' === $epp_reg['code'], 'generic EPP delayed' );

class ZndoFakeCommerce {
	public $authorized = false;
	public $captured   = false;
	public $voided     = false;

	public function authorize( array $order ) {
		unset( $order );
		$this->authorized = true;
		return array( 'ok' => true, 'id' => 'auth_1' );
	}

	public function capture( array $auth ) {
		unset( $auth );
		$this->captured = true;
	}

	public function void( array $auth ) {
		unset( $auth );
		$this->voided = true;
	}
}

$commerce = new ZndoFakeCommerce();
$fail_adapter = new SandboxAdapter();
$fail_flow = Checkout::authorize_submit_capture(
	$commerce,
	array( 'fqdn' => 'ok.com', 'idempotency_key' => 'k-fail', 'force_fail' => true ),
	function ( $order ) use ( $fail_adapter ) {
		return $fail_adapter->register( $order );
	}
);
zndo_assert( empty( $fail_flow['ok'] ) && empty( $fail_flow['captured'] ) && ! empty( $fail_flow['voided'] ) && $commerce->authorized && ! $commerce->captured && $commerce->voided, 'failed registration does not capture payment' );

$commerce2 = new ZndoFakeCommerce();
$ok_adapter = new SandboxAdapter();
$ok_flow = Checkout::authorize_submit_capture(
	$commerce2,
	array( 'fqdn' => 'freshname.com', 'idempotency_key' => 'k-ok' ),
	function ( $order ) use ( $ok_adapter ) {
		return $ok_adapter->register( $order );
	}
);
zndo_assert( ! empty( $ok_flow['ok'] ) && ! empty( $ok_flow['captured'] ) && ! empty( $ok_flow['registrar']['owned'] ), 'successful register captures after registrar confirm' );

$masked = Secrets::mask_auth_code( 'SECRETCODE1234' );
zndo_assert( false === strpos( $masked, 'SECRET' ) && '1234' === substr( $masked, -4 ), 'auth code masked in logs' );
$redacted = Secrets::redact( array( 'auth_code' => 'ABCDEFGH', 'fqdn' => 'x.com' ) );
zndo_assert( 'ABCDEFGH' !== $redacted['auth_code'] && 'x.com' === $redacted['fqdn'], 'redact strips auth codes' );

$v1 = array(
	array( 'type' => 'A', 'name' => '@', 'value' => '192.0.2.10', 'ttl' => 3600 ),
);
$v2 = array(
	array( 'type' => 'A', 'name' => '@', 'value' => '192.0.2.20', 'ttl' => 3600 ),
	array( 'type' => 'MX', 'name' => '@', 'value' => 'mail.example.com', 'ttl' => 3600, 'priority' => 10 ),
);
$diff = ZoneEditor::diff( $v1, $v2 );
zndo_assert( ! empty( $diff['additions'] ) && ! empty( $diff['updates'] ) && ! empty( $diff['warnings'] ), 'dns diff preview' );
$rollback = ZoneEditor::diff( $v2, $v1 );
zndo_assert( 1 === count( $rollback['removals'] ) && 1 === count( $rollback['updates'] ), 'dns version rollback preview restores prior records' );

$invalid = ZoneEditor::validate_record( array( 'type' => 'A', 'name' => '@', 'value' => 'not-an-ip', 'ttl' => 3600 ) );
zndo_assert( empty( $invalid['ok'] ), 'dns syntax validation' );

$dims = Scoring::dimensions( 'hello.com', PriceSnapshot::make( Money::of( 899, 'USD' ), Money::of( 1299, 'USD' ) ) );
zndo_assert( isset( $dims['length'], $dims['spelling'], $dims['tld_fit'], $dims['renewal_cost'] ) && ! isset( $dims['score'] ), 'scoring dimensions are separate' );

$ai_off = AiGuard::suggestions_allowed( false );
zndo_assert( 501 === $ai_off['status'] && empty( $ai_off['ok'] ), 'AI 501 without zunnesco_ai()' );
$buy = AiGuard::may_mutate( 'buy', false );
zndo_assert( empty( $buy['ok'] ), 'AI cannot buy domain without confirmation' );
$buy_ok = AiGuard::may_mutate( 'buy', true );
zndo_assert( ! empty( $buy_ok['ok'] ), 'AI mutate allowed only with confirmation' );

$snap = PriceSnapshot::make( Money::of( 899, 'USD' ), Money::of( 1299, 'USD' ), array( 'premium_renewal' => true ) );
zndo_assert( 899 === $snap['first_year']['minor'] && 1299 === $snap['renewal']['minor'] && ! empty( $snap['premium_renewal'] ), 'first-year vs renewal price snapshot' );

$neg = PriceSnapshot::make(
	Money::of( 899, 'USD' ),
	Money::of( 1299, 'USD' ),
	array(
		'cost_create'   => Money::of( 2000, 'USD' ),
		'retail_create' => Money::of( 899, 'USD' ),
	)
);
zndo_assert( ! empty( $neg['negative_margin'] ) && empty( $neg['can_auto_sell'] ), 'negative margin requires approval flag' );

$no_key = $adapter->register( array( 'fqdn' => 'n.com' ) );
zndo_assert( empty( $no_key['ok'] ) && 'IDEMPOTENCY_REQUIRED' === $no_key['code'], 'idempotency key required' );

$first = $adapter->register( array( 'fqdn' => 'idem.com', 'idempotency_key' => 'abc' ) );
$second = $adapter->register( array( 'fqdn' => 'idem.com', 'idempotency_key' => 'abc' ) );
zndo_assert( ! empty( $first['ok'] ) && $first['external_id'] === $second['external_id'], 'idempotent register replay' );

$sync = $adapter->synchronize( $first['external_id'] );
zndo_assert( null === $sync['grace_until'] && null === $sync['redemption_until'], 'lifecycle dates not invented' );

if ( $failed ) {
	fwrite( STDERR, "$failed failed\n" );
	exit( 1 );
}

echo "ok\n";

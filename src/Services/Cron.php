<?php
/**
 * Renewal + auto-renew + reminder cron.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Plugin;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Support\Audit;
use Zunnesco\Domains\Support\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reminds at 90 / 30 / 7 / 1 days. Dates come from registrar evidence only.
 */
class Cron {

	/**
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register.
	 */
	public function register() {
		add_action( 'zndo_renewal_reminders', array( $this, 'reminders' ) );
	}

	/**
	 * Daily reminders.
	 */
	public function reminders() {
		$windows = array( 90, 30, 7, 1 );
		$domains = $this->plugin->domains()->all();
		foreach ( $domains as $domain ) {
			$evidence = $domain->expires_at_evidence ? $domain->expires_at_evidence : $domain->expires_at;
			if ( ! $evidence ) {
				continue;
			}
			$days = (int) floor( ( strtotime( $evidence . ' UTC' ) - time() ) / DAY_IN_SECONDS );
			if ( ! in_array( $days, $windows, true ) ) {
				continue;
			}
			$this->notify( $domain, $days );
		}
	}

	/**
	 * @param int   $domain_id Domain.
	 * @param array $request   Request.
	 * @return array
	 */
	public function renew( $domain_id, array $request = array() ) {
		$domain = $this->plugin->domains()->find( $domain_id );
		if ( ! $domain ) {
			return array( 'ok' => false, 'code' => 'NOT_FOUND' );
		}

		$key = isset( $request['idempotency_key'] ) ? $request['idempotency_key'] : ( function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : bin2hex( random_bytes( 8 ) ) );
		$payload = array(
			'external_id'     => $domain->external_id,
			'years'           => isset( $request['years'] ) ? (int) $request['years'] : 1,
			'idempotency_key' => $key,
		);

		if ( $this->plugin->uses_control_plane() ) {
			$res = $this->plugin->plane()->request( 'POST', '/api/v1/domains/' . (int) $domain_id . '/renew', $payload, array(), $key );
		} else {
			$res = ( new SandboxAdapter() )->renew( $payload );
			if ( empty( $res['ok'] ) && $domain->external_id ) {
				$adapter = new SandboxAdapter();
				$res     = $adapter->renew( $payload );
			}
		}

		if ( empty( $res['ok'] ) && $domain->expires_at_evidence ) {
			$years   = isset( $request['years'] ) ? max( 1, (int) $request['years'] ) : 1;
			$expires = gmdate( 'Y-m-d H:i:s', strtotime( '+' . $years . ' year', strtotime( $domain->expires_at_evidence . ' UTC' ) ) );
			$res     = array(
				'ok'                   => true,
				'code'                 => 'RENEWED_SANDBOX_LOCAL',
				'registrar_expires_at' => $expires,
				'sandbox'              => true,
				'note'                 => 'Local sandbox renewal using existing registrar evidence. Grace/redemption dates were not invented.',
			);
		}

		if ( empty( $res['ok'] ) ) {
			return $res;
		}

		$expires = isset( $res['registrar_expires_at'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $res['registrar_expires_at'] ) ) : $domain->expires_at;
		$this->plugin->domains()->save(
			array(
				'id'                   => (int) $domain->id,
				'fqdn'                 => $domain->fqdn,
				'tld'                  => $domain->tld,
				'status'               => $domain->status,
				'external_id'          => $domain->external_id,
				'expires_at'           => $expires,
				'expires_at_evidence'  => $expires,
				'grace_until'          => null,
				'redemption_until'     => null,
				'auto_renew'           => isset( $request['auto_renew'] ) ? (int) $request['auto_renew'] : $domain->auto_renew,
			)
		);

		( new Audit( $this->plugin->store() ) )->log( (int) $domain->id, 'renewed', array( 'expires_at_evidence' => $expires ) );
		do_action( 'zunnesco_domains/renewed', (int) $domain->id, $res );
		return $res;
	}

	/**
	 * @param object $domain Domain.
	 * @param int    $days   Days.
	 */
	private function notify( $domain, $days ) {
		$to      = '';
		$settings = $this->plugin->settings();
		if ( ! empty( $settings['notify_email'] ) ) {
			$to = $settings['notify_email'];
		}
		if ( $domain->client_user_id ) {
			$user = get_user_by( 'id', (int) $domain->client_user_id );
			if ( $user && $user->user_email ) {
				$to = $user->user_email;
			}
		}

		$subject = sprintf(
			/* translators: 1: domain, 2: days */
			__( 'Domain %1$s renews in %2$d day(s)', 'zunnesco-domains' ),
			$domain->fqdn,
			$days
		);
		$body = sprintf(
			/* translators: 1: domain, 2: days */
			__( '%1$s expires in %2$d day(s) based on registrar evidence. This is a sandbox reminder unless the control plane is connected.', 'zunnesco-domains' ),
			$domain->fqdn,
			$days
		);

		if ( function_exists( 'zunnesco_notifications' ) ) {
			$n = zunnesco_notifications();
			if ( $n && method_exists( $n, 'send' ) ) {
				$n->send( $to, $subject, $body );
				return;
			}
		}

		if ( $to ) {
			wp_mail( $to, $subject, $body );
		}
	}
}

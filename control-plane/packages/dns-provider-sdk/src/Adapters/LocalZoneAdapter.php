<?php
/**
 * Local zone editor. Fully working without a live DNS API.
 *
 * @package Zunnesco\Domains\DnsProvider
 */

namespace Zunnesco\Domains\DnsProvider\Adapters;

use Zunnesco\Domains\DnsProvider\DnsProviderAdapter;
use Zunnesco\Domains\DnsProvider\ZoneEditor;
use Zunnesco\Domains\Registrar\Capability;

/**
 * In-memory / array-backed zone store used by WordPress sandbox tables.
 */
class LocalZoneAdapter implements DnsProviderAdapter {

	/**
	 * @var array
	 */
	private $zones = array();

	/**
	 * {@inheritdoc}
	 */
	public function capabilities( $tld ) {
		$tld = Capability::normalize_tld( $tld );
		return array(
			'tld'        => $tld,
			'supported'  => true,
			'result'     => 'supported',
			'flags'      => array( 'zone_edit', 'versions', 'rollback', 'templates' ),
			'source'     => 'local',
			'live'       => false,
			'sandbox'    => true,
			'note'       => 'Local DNS editor. Registrar and DNS provider remain separate models.',
			'checked_at' => gmdate( 'c' ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_zone( $zone ) {
		$zone = strtolower( (string) $zone );
		return array(
			'ok'      => true,
			'zone'    => $zone,
			'records' => isset( $this->zones[ $zone ] ) ? $this->zones[ $zone ] : array(),
			'source'  => 'local',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function publish( $zone, array $records ) {
		$zone   = strtolower( (string) $zone );
		$valid  = array();
		$errors = array();
		foreach ( $records as $record ) {
			$check = ZoneEditor::validate_record( $record );
			if ( empty( $check['ok'] ) ) {
				$errors[] = $check;
				continue;
			}
			$valid[] = $check['record'];
		}

		if ( $errors ) {
			return array(
				'ok'     => false,
				'code'   => 'INVALID_RECORDS',
				'errors' => $errors,
			);
		}

		$current = isset( $this->zones[ $zone ] ) ? $this->zones[ $zone ] : array();
		$preview = ZoneEditor::diff( $current, $valid );
		if ( $preview['conflicts'] ) {
			return array(
				'ok'      => false,
				'code'    => 'CONFLICTS',
				'preview' => $preview,
			);
		}

		$this->zones[ $zone ] = $valid;

		return array(
			'ok'      => true,
			'zone'    => $zone,
			'records' => $valid,
			'preview' => $preview,
			'source'  => 'local',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function nameservers( $zone ) {
		unset( $zone );
		return array(
			'ok'           => true,
			'nameservers'  => array( 'ns1.sandbox.invalid', 'ns2.sandbox.invalid' ),
			'source'       => 'local',
			'live'         => false,
		);
	}
}

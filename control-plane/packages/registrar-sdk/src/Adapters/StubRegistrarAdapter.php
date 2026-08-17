<?php
/**
 * Honest HTTP-client stubs. No fake success.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

use Zunnesco\Domains\Registrar\Capability;
use Zunnesco\Domains\Registrar\RegistrarAdapter;

/**
 * Shared stub behaviour for live registrars that are not configured.
 */
abstract class StubRegistrarAdapter implements RegistrarAdapter {

	/**
	 * @return string
	 */
	abstract protected function driver();

	/**
	 * TLDs this driver may support once credentials exist. Empty until configured.
	 *
	 * @return array
	 */
	protected function known_tlds() {
		return array();
	}

	/**
	 * @return bool
	 */
	protected function configured() {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function capabilities( $tld ) {
		$tld  = Capability::normalize_tld( $tld );
		$known = $this->known_tlds();

		if ( $known && ! isset( $known[ $tld ] ) ) {
			$cap            = Capability::unsupported( $tld );
			$cap['driver']  = $this->driver();
			$cap['note']    = $this->driver() . ' has not advertised this TLD via capabilities().';
			return $cap;
		}

		if ( ! $this->configured() ) {
			return array(
				'tld'        => $tld,
				'supported'  => false,
				'result'     => 'unsupported',
				'flags'      => array(),
				'checked_at' => gmdate( 'c' ),
				'source'     => $this->driver(),
				'code'       => 'NOT_CONFIGURED',
				'note'       => $this->driver() . ' credentials are not configured. Capabilities are not assumed.',
			);
		}

		return array(
			'tld'        => $tld,
			'supported'  => isset( $known[ $tld ] ),
			'result'     => isset( $known[ $tld ] ) ? 'supported' : 'unsupported',
			'flags'      => isset( $known[ $tld ]['flags'] ) ? $known[ $tld ]['flags'] : array(),
			'checked_at' => gmdate( 'c' ),
			'source'     => $this->driver(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function search( $query ) {
		return $this->not_configured( 'search', $query );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register( $request ) {
		return $this->not_configured( 'register', $request );
	}

	/**
	 * {@inheritdoc}
	 */
	public function transfer( $request ) {
		return $this->not_configured( 'transfer', $request );
	}

	/**
	 * {@inheritdoc}
	 */
	public function renew( $request ) {
		return $this->not_configured( 'renew', $request );
	}

	/**
	 * {@inheritdoc}
	 */
	public function synchronize( $external_id ) {
		return $this->not_configured( 'synchronize', $external_id );
	}

	/**
	 * {@inheritdoc}
	 */
	public function normalizeWebhook( array $payload ) {
		return $this->not_configured( 'webhook', $payload );
	}

	/**
	 * @param string $op   Operation.
	 * @param mixed  $data Input.
	 * @return array
	 */
	protected function not_configured( $op, $data ) {
		unset( $data );
		return array(
			'ok'      => false,
			'code'    => 'NOT_CONFIGURED',
			'status'  => 'unsupported',
			'owned'   => false,
			'driver'  => $this->driver(),
			'op'      => $op,
			'live'    => false,
			'note'    => $this->driver() . ' is a Core stub. No fake success is returned.',
		);
	}
}

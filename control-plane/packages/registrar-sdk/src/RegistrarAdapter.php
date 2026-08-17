<?php
/**
 * Registrar adapter contract.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar;

/**
 * Live registrar operations. Capabilities are never assumed.
 */
interface RegistrarAdapter {

	/**
	 * Detect what this registrar can do for a TLD.
	 *
	 * @param string $tld TLD without leading dot.
	 * @return array
	 */
	public function capabilities( $tld );

	/**
	 * Search availability. Query may be a label or FQDN.
	 *
	 * @param mixed $query Search query or structured array.
	 * @return array
	 */
	public function search( $query );

	/**
	 * Submit a registration. Must not invent ownership.
	 *
	 * @param mixed $request Registration request.
	 * @return array
	 */
	public function register( $request );

	/**
	 * Submit or continue a transfer.
	 *
	 * @param mixed $request Transfer request.
	 * @return array
	 */
	public function transfer( $request );

	/**
	 * Renew a domain using registrar evidence dates only.
	 *
	 * @param mixed $request Renewal request.
	 * @return array
	 */
	public function renew( $request );

	/**
	 * Pull current registrar/registry state.
	 *
	 * @param string $external_id Registrar object id.
	 * @return array
	 */
	public function synchronize( $external_id );

	/**
	 * Normalize an inbound webhook payload.
	 *
	 * @param array $payload Raw payload.
	 * @return array
	 */
	public function normalizeWebhook( array $payload );
}

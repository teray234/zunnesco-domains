<?php
/**
 * Cloudflare Registrar stub.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

/**
 * HTTP client skeleton. Does not invent availability.
 */
class CloudflareRegistrarAdapter extends StubRegistrarAdapter {

	/**
	 * @var string
	 */
	private $token;

	/**
	 * @var string
	 */
	private $base_url = 'https://api.cloudflare.com/client/v4';

	/**
	 * @param string $token API token.
	 */
	public function __construct( $token = '' ) {
		$this->token = (string) $token;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function driver() {
		return 'cloudflare_registrar';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function configured() {
		return '' !== $this->token;
	}

	/**
	 * Cloudflare Registrar TLD set is not assumed. Empty until a live capabilities call succeeds.
	 *
	 * @return array
	 */
	protected function known_tlds() {
		return array();
	}

	/**
	 * Skeleton GET. Never treats an empty body as available.
	 *
	 * @param string $path Path.
	 * @return array
	 */
	public function http_get( $path ) {
		if ( ! $this->configured() ) {
			return $this->not_configured( 'http_get', $path );
		}

		return array(
			'ok'     => false,
			'code'   => 'STUB_HTTP',
			'status' => 'unknown',
			'owned'  => false,
			'note'   => 'Cloudflare Registrar HTTP client is a skeleton. Live calls are not executed in Core.',
			'url'    => rtrim( $this->base_url, '/' ) . '/' . ltrim( (string) $path, '/' ),
		);
	}
}

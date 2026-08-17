<?php
/**
 * Namecheap registrar stub.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

/**
 * No fake success.
 */
class NamecheapAdapter extends StubRegistrarAdapter {

	/**
	 * @var string
	 */
	private $api_user;

	/**
	 * @var string
	 */
	private $api_key;

	/**
	 * @param string $api_user User.
	 * @param string $api_key  Key.
	 */
	public function __construct( $api_user = '', $api_key = '' ) {
		$this->api_user = (string) $api_user;
		$this->api_key  = (string) $api_key;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function driver() {
		return 'namecheap';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function configured() {
		return '' !== $this->api_user && '' !== $this->api_key;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function known_tlds() {
		return array();
	}
}
